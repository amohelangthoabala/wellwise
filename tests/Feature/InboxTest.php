<?php

use App\Enums\EmailStatus;
use App\Enums\MailDirection;
use App\Enums\MailFolder;
use App\Enums\UserRole;
use App\Jobs\ImportReceivedEmail;
use App\Mail\Inbox\InboxEmail;
use App\Models\Customer;
use App\Models\EmailLog;
use App\Models\Enquiry;
use App\Models\MailAttachment;
use App\Models\MailMessage;
use App\Models\MailThread;
use App\Models\User;
use App\Notifications\NewInboxEmail;
use App\Notifications\TestPush;
use App\Support\Resend\WebhookSignature;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config([
        'inbox.domain' => 'wellwise.test',
        'inbox.mailboxes' => ['hello@wellwise.test', 'sponsors@wellwise.test'],
        'mail.from.address' => 'hello@wellwise.test',
        'services.resend.key' => 're_test',
        'services.resend.webhook_secret' => 'whsec_'.base64_encode('test-secret'),
    ]);
    Storage::fake('local');
    $this->owner = User::factory()->create(['role' => UserRole::Owner]);
    $this->actingAs($this->owner);
});

/** Posts a webhook signed the way Resend signs it. */
function resendWebhook(array $payload, ?string $key = 'test-secret', ?int $timestamp = null)
{
    $body = json_encode($payload, JSON_THROW_ON_ERROR);
    $timestamp = (string) ($timestamp ?? time());
    $id = 'msg_'.uniqid();

    return test()->call('POST', '/webhooks/resend', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_SVIX_ID' => $id,
        'HTTP_SVIX_TIMESTAMP' => $timestamp,
        'HTTP_SVIX_SIGNATURE' => 'v1,'.WebhookSignature::sign($id, $timestamp, $body, (string) $key),
    ], $body);
}

/**
 * Fakes Resend's API for one received email.
 *
 * @param  array<string, mixed>  $overrides
 */
function fakeReceived(string $id, array $overrides = [], array $files = []): void
{
    $email = [
        'object' => 'email',
        'id' => $id,
        'from' => 'thandi@sponsor.example',
        'to' => ['sponsors@wellwise.test'],
        'cc' => [],
        'subject' => 'Sponsoring the Girls Club',
        'html' => '<p>Hello, we would like to <b>sponsor</b> you.</p>',
        'text' => "Hello, we would like to sponsor you.\n",
        'headers' => ['from' => 'Thandi Mokoena <thandi@sponsor.example>'],
        'message_id' => "<{$id}@sponsor.example>",
        'authentication' => ['spf' => 'pass', 'dkim' => 'pass', 'dmarc' => 'pass'],
        'created_at' => '2026-12-15T09:00:00.000Z',
        'attachments' => array_map(fn ($f) => ['id' => $f['id'], 'filename' => $f['filename']], $files),
        ...$overrides,
    ];

    Http::fake([
        "api.resend.com/emails/receiving/{$id}/attachments*" => Http::response(['object' => 'list', 'has_more' => false, 'data' => array_map(fn ($f) => [
            'content_disposition' => 'attachment', 'content_id' => null, 'size' => 9,
            'content_type' => 'application/pdf', 'download_url' => "https://cdn.resend.app/{$f['id']}", ...$f,
        ], $files)]),
        "api.resend.com/emails/receiving/{$id}" => Http::response($email),
        'cdn.resend.app/*' => Http::response('%PDF-file'),
    ]);
}

function receive(string $id, array $overrides = [], array $files = []): MailMessage
{
    fakeReceived($id, $overrides, $files);
    ImportReceivedEmail::dispatchSync($id);

    return MailMessage::query()->where('provider_id', $id)->firstOrFail();
}

it('is for the owner only', function () {
    foreach ([UserRole::Orders, UserRole::Events] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]));
        $this->get('/admin/inbox')->assertForbidden();
        $this->post('/admin/push-subscriptions/test')->assertForbidden();
    }
});

it('refuses webhooks that Resend did not sign', function () {
    Queue::fake();

    resendWebhook(['type' => 'email.received', 'data' => ['email_id' => 'e1']], 'wrong-secret')->assertUnauthorized();
    resendWebhook(['type' => 'email.received', 'data' => ['email_id' => 'e1']], timestamp: time() - 3600)->assertUnauthorized();
    $this->postJson('/webhooks/resend', ['type' => 'email.received', 'data' => ['email_id' => 'e1']])->assertUnauthorized();

    Queue::assertNothingPushed();
});

it('queues each received email to be fetched', function () {
    Queue::fake();

    resendWebhook(['type' => 'email.received', 'data' => ['email_id' => 'e1']])->assertStatus(202);

    Queue::assertPushed(ImportReceivedEmail::class, fn ($job) => $job->emailId === 'e1');
});

it('files a received email with its attachments and notifies the owner', function () {
    Notification::fake();
    Customer::query()->create(['email' => 'thandi@sponsor.example']);

    $message = receive('e1', files: [['id' => 'a1', 'filename' => 'proposal.pdf']]);
    $thread = $message->thread;

    expect($thread->mailbox)->toBe('sponsors@wellwise.test')
        ->and($thread->contact_email)->toBe('thandi@sponsor.example')
        ->and($thread->contact_name)->toBe('Thandi Mokoena')
        ->and($thread->is_unread)->toBeTrue()
        ->and($thread->folder)->toBe(MailFolder::Inbox)
        ->and($thread->customer_id)->not->toBeNull()
        ->and($thread->snippet)->toBe('Hello, we would like to sponsor you.')
        ->and($message->direction)->toBe(MailDirection::In)
        ->and($message->attachments)->toHaveCount(1);

    Storage::disk('local')->assertExists($message->attachments->first()->path);
    Notification::assertSentTo($this->owner, NewInboxEmail::class);
});

it('fetches each email once even if Resend calls twice', function () {
    Notification::fake();

    receive('e1');
    ImportReceivedEmail::dispatchSync('e1');

    expect(MailMessage::query()->count())->toBe(1);
});

it('keeps replies in the same conversation and brings archived ones back', function () {
    Notification::fake();
    $first = receive('e1');
    $first->thread->update(['folder' => MailFolder::Archived, 'is_unread' => false]);

    $reply = receive('e2', [
        'subject' => 'Re: Sponsoring the Girls Club',
        'headers' => ['from' => 'thandi@sponsor.example', 'in-reply-to' => '<e1@sponsor.example>', 'references' => '<e1@sponsor.example>'],
    ]);

    expect($reply->mail_thread_id)->toBe($first->mail_thread_id)
        ->and($reply->thread->folder)->toBe(MailFolder::Inbox)
        ->and($reply->thread->is_unread)->toBeTrue()
        ->and($reply->thread->message_count)->toBe(2);
});

it('matches a reply by subject when the mail app dropped the headers', function () {
    Notification::fake();
    $first = receive('e1');

    $reply = receive('e2', ['subject' => 'RE: Fwd: Sponsoring the Girls Club']);
    $other = receive('e3', ['subject' => 'Something else']);

    expect($reply->mail_thread_id)->toBe($first->mail_thread_id)
        ->and($other->mail_thread_id)->not->toBe($first->mail_thread_id);
});

it('links a reply to one of the site’s own emails to what it was about', function () {
    Notification::fake();
    $enquiry = Enquiry::query()->create(['customer_id' => Customer::query()->create(['email' => 'thandi@sponsor.example'])->id, 'type' => 'contact', 'message' => 'Hi']);
    EmailLog::query()->create(['recipient' => 'thandi@sponsor.example', 'mailable' => 'EnquiryReply', 'subject' => 'Your enquiry',
        'related_type' => 'enquiry', 'related_id' => $enquiry->id, 'message_id' => '<site-1@resend.dev>']);

    $message = receive('e1', ['subject' => 'Re: Your enquiry', 'headers' => ['from' => 'thandi@sponsor.example', 'in-reply-to' => '<site-1@resend.dev>']]);

    expect($message->thread->related_type)->toBe('enquiry')
        ->and($message->thread->related_id)->toBe($enquiry->id);
});

it('sends forged mail and senders marked as spam to spam, without a notification', function () {
    Notification::fake();

    $forged = receive('e1', ['authentication' => ['spf' => 'fail', 'dkim' => 'fail', 'dmarc' => 'fail']]);
    expect($forged->thread->folder)->toBe(MailFolder::Spam);

    $again = receive('e2', ['subject' => 'Different subject']);
    expect($again->thread->folder)->toBe(MailFolder::Spam);

    Notification::assertNothingSent();
});

it('ignores the site’s own notifications to the shop address', function () {
    fakeReceived('e1', ['from' => 'hello@wellwise.test', 'headers' => ['from' => 'WellWise <hello@wellwise.test>']]);

    ImportReceivedEmail::dispatchSync('e1');

    expect(MailThread::query()->count())->toBe(0);
});

it('lists conversations by folder and searches them', function () {
    Notification::fake();
    receive('e1');
    receive('e2', ['from' => 'nthabi@example.com', 'headers' => ['from' => 'nthabi@example.com'], 'subject' => 'Bulk order']);
    MailThread::query()->where('contact_email', 'nthabi@example.com')->update(['folder' => 'archived']);

    $this->get('/admin/inbox')->assertInertia(fn (Assert $page) => $page
        ->component('admin/inbox/index')
        ->has('threads.data', 1)
        ->where('threads.data.0.contact', 'Thandi Mokoena')
        ->where('threads.data.0.unread', true)
        ->where('views.0.count', 1));

    $this->get('/admin/inbox?view=archived')->assertInertia(fn (Assert $page) => $page->has('threads.data', 1)->where('threads.data.0.subject', 'Bulk order'));
    $this->get('/admin/inbox?search=nothing-matches')->assertInertia(fn (Assert $page) => $page->has('threads.data', 0));
});

it('marks a conversation read when opened', function () {
    Notification::fake();
    $thread = receive('e1')->thread;

    $this->get("/admin/inbox/{$thread->id}")->assertInertia(fn (Assert $page) => $page
        ->component('admin/inbox/show')
        ->where('thread.messages.0.html', '<p>Hello, we would like to <b>sponsor</b> you.</p>')
        ->where('replyFrom', 'sponsors@wellwise.test'));

    expect($thread->fresh()->is_unread)->toBeFalse();
});

it('replies in the conversation with the right headers, quote and files', function () {
    Notification::fake();
    Mail::fake();
    $thread = receive('e1')->thread;

    $this->post("/admin/inbox/{$thread->id}/reply", [
        'from' => 'sponsors@wellwise.test',
        'cc' => 'board@wellwise.test, Lerato@example.com',
        'body' => "Dear Thandi,\n\nThank you!",
        'attachments' => [UploadedFile::fake()->create('pack.pdf', 20, 'application/pdf')],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $reply = MailMessage::query()->where('direction', 'out')->firstOrFail();

    expect($reply->subject)->toBe('Re: Sponsoring the Girls Club')
        ->and($reply->in_reply_to)->toBe('<e1@sponsor.example>')
        ->and($reply->cc)->toBe(['board@wellwise.test', 'lerato@example.com'])
        ->and($reply->html)->toContain('<p style="margin:0 0 1em">Dear Thandi,</p>')
        ->and($reply->html)->toContain('Thandi Mokoena &lt;thandi@sponsor.example&gt; wrote:')
        ->and($reply->attachments)->toHaveCount(1)
        ->and($reply->emailLog->related_type)->toBe('mail_thread');

    Mail::assertSent(InboxEmail::class, function (InboxEmail $mail) {
        return $mail->hasTo('thandi@sponsor.example')
            && $mail->hasFrom('sponsors@wellwise.test')
            && $mail->hasCc('board@wellwise.test')
            && $mail->headers()->text === ['In-Reply-To' => '<e1@sponsor.example>']
            && count($mail->attachments()) === 1;
    });
});

it('only sends from the shop’s own addresses and checks copies', function () {
    Notification::fake();
    $thread = receive('e1')->thread;

    $this->post("/admin/inbox/{$thread->id}/reply", ['from' => 'someone@gmail.com', 'body' => 'Hi'])->assertSessionHasErrors('from');
    $this->post("/admin/inbox/{$thread->id}/reply", ['from' => 'hello@wellwise.test', 'cc' => 'not-an-address', 'body' => 'Hi'])->assertSessionHasErrors('cc');

    expect(MailMessage::query()->where('direction', 'out')->count())->toBe(0);
});

it('starts a new conversation', function () {
    Mail::fake();

    $response = $this->post('/admin/inbox', [
        'from' => 'sponsors@wellwise.test',
        'to' => 'Partner@Example.com',
        'subject' => 'Partnership proposal',
        'body' => 'Hello',
    ]);

    $thread = MailThread::query()->firstOrFail();
    $response->assertRedirect("/admin/inbox/{$thread->id}");

    expect($thread->contact_email)->toBe('partner@example.com')
        ->and($thread->assigned_to)->toBe($this->owner->id)
        ->and($thread->message_count)->toBe(1)
        ->and($thread->is_unread)->toBeFalse();

    Mail::assertSent(InboxEmail::class, fn (InboxEmail $mail) => $mail->hasTo('partner@example.com'));
});

it('records Resend’s id, Message-ID and delivery reports on sent emails', function () {
    Mail::fake();
    $this->post('/admin/inbox', ['from' => 'hello@wellwise.test', 'to' => 'a@example.com', 'subject' => 'Hi', 'body' => 'Hello']);
    $log = EmailLog::query()->firstOrFail();
    $log->update(['provider_id' => 'r-1']);

    resendWebhook(['type' => 'email.sent', 'data' => ['email_id' => 'r-1', 'message_id' => '<out-1@resend.dev>']])->assertOk();
    expect($log->fresh()->message_id)->toBe('<out-1@resend.dev>')
        ->and(MailMessage::query()->first()->message_id)->toBe('<out-1@resend.dev>');

    resendWebhook(['type' => 'email.bounced', 'data' => ['email_id' => 'r-1', 'bounce' => ['message' => 'Mailbox does not exist']]])->assertOk();
    resendWebhook(['type' => 'email.delivered', 'data' => ['email_id' => 'r-1']])->assertOk();

    expect($log->fresh()->status)->toBe(EmailStatus::Bounced)
        ->and($log->fresh()->last_error)->toBe('Mailbox does not exist');
});

it('marks emails delivered and explains quota failures', function () {
    $delivered = EmailLog::query()->create(['recipient' => 'a@example.com', 'mailable' => 'OrderPlaced', 'subject' => 'x', 'status' => 'sent', 'provider_id' => 'r-1']);
    $failed = EmailLog::query()->create(['recipient' => 'b@example.com', 'mailable' => 'OrderPlaced', 'subject' => 'y', 'status' => 'sent', 'provider_id' => 'r-2']);

    resendWebhook(['type' => 'email.delivered', 'data' => ['email_id' => 'r-1']]);
    resendWebhook(['type' => 'email.failed', 'data' => ['email_id' => 'r-2', 'failed' => ['reason' => 'reached_daily_quota']]]);

    expect($delivered->fresh()->status)->toBe(EmailStatus::Delivered)
        ->and($failed->fresh()->status)->toBe(EmailStatus::Failed)
        ->and($failed->fresh()->last_error)->toContain('sending limit');
});

it('archives, marks as spam, assigns and deletes conversations', function () {
    Notification::fake();
    $message = receive('e1', files: [['id' => 'a1', 'filename' => 'proposal.pdf']]);
    $thread = $message->thread;
    $path = $message->attachments->first()->path;

    $this->patch("/admin/inbox/{$thread->id}", ['folder' => 'archived'])->assertRedirect('/admin/inbox');
    expect($thread->fresh()->folder)->toBe(MailFolder::Archived);

    $this->patch("/admin/inbox/{$thread->id}", ['assigned_to' => $this->owner->id])->assertRedirect();
    expect($thread->fresh()->assigned_to)->toBe($this->owner->id);

    $this->patch("/admin/inbox/{$thread->id}", ['unread' => true]);
    expect($thread->fresh()->is_unread)->toBeTrue();

    $this->patch("/admin/inbox/{$thread->id}", ['folder' => 'spam']);
    $this->delete("/admin/inbox/{$thread->id}")->assertRedirect('/admin/inbox?view=spam');

    expect(MailThread::query()->count())->toBe(0)
        ->and(MailAttachment::query()->count())->toBe(0);
    Storage::disk('local')->assertMissing($path);
});

it('downloads attachments as files', function () {
    Notification::fake();
    $file = receive('e1', files: [['id' => 'a1', 'filename' => 'proposal.pdf']])->attachments->first();

    $this->get("/admin/inbox-files/{$file->id}")
        ->assertOk()
        ->assertDownload('proposal.pdf');
});

it('turns push notifications on and off for a device', function () {
    $subscription = [
        'endpoint' => 'https://push.example.com/abc',
        'keys' => ['p256dh' => 'BPublicKey', 'auth' => 'AuthToken'],
        'contentEncoding' => 'aes128gcm',
    ];

    $this->postJson('/admin/push-subscriptions', $subscription)->assertNoContent();
    expect($this->owner->pushSubscriptions()->count())->toBe(1);

    Notification::fake();
    $this->post('/admin/push-subscriptions/test')->assertRedirect();
    Notification::assertSentTo($this->owner, TestPush::class);

    $this->deleteJson('/admin/push-subscriptions', ['endpoint' => 'https://push.example.com/abc'])->assertNoContent();
    expect($this->owner->pushSubscriptions()->count())->toBe(0);
});
