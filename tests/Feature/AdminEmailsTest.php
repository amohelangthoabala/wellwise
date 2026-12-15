<?php

use App\Enums\EmailStatus;
use App\Enums\UserRole;
use App\Jobs\SendLoggedEmail;
use App\Mail\Enquiries\EnquiryReply;
use App\Models\Customer;
use App\Models\EmailLog;
use App\Models\Enquiry;
use App\Models\User;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Failed\FailedJobProviderInterface;
use Illuminate\Support\Facades\Artisan;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Owner]));
});

function emailLog(array $attributes = []): EmailLog
{
    return EmailLog::query()->create([
        'recipient' => 'reader@example.com',
        'mailable' => 'OrderOnItsWay',
        'subject' => 'Your order is on its way',
        ...$attributes,
    ]);
}

it('is for the owner only', function () {
    foreach ([UserRole::Orders, UserRole::Events] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]));
        $this->get('/admin/emails')->assertForbidden();
    }
});

it('lists emails with their type, link and failures', function () {
    $enquiry = Enquiry::query()->create(['customer_id' => Customer::query()->create(['email' => 'a@example.com'])->id, 'type' => 'contact', 'message' => 'Hi']);
    emailLog(['status' => EmailStatus::Sent, 'sent_at' => now()]);
    emailLog(['recipient' => 'bad@example', 'status' => EmailStatus::Failed, 'last_error' => 'Mailbox not found', 'failed_job' => 'abc',
        'related_type' => 'enquiry', 'related_id' => $enquiry->id, 'mailable' => 'EnquiryReply']);

    $this->get('/admin/emails')->assertInertia(fn (Assert $page) => $page
        ->component('admin/emails/index')
        ->has('emails.data', 2)
        ->where('counts.failed', 1)
        ->where('kinds', [['value' => 'EnquiryReply', 'label' => 'Enquiry reply'], ['value' => 'OrderOnItsWay', 'label' => 'Order on its way']]));

    $this->get('/admin/emails?status=failed')->assertInertia(fn (Assert $page) => $page
        ->has('emails.data', 1)
        ->where('emails.data.0.error', 'Mailbox not found')
        ->where('emails.data.0.canResend', true)
        ->where('emails.data.0.related', ['label' => 'Enquiry', 'href' => "/admin/enquiries/{$enquiry->id}"]));

    $this->get('/admin/emails?search=bad@')->assertInertia(fn (Assert $page) => $page->has('emails.data', 1));
});

it('remembers which failed job an email was, so it can be sent again', function () {
    $log = emailLog();
    $job = Mockery::mock(Job::class);
    $job->shouldReceive('uuid')->andReturn('9f1c-uuid');

    $sender = new SendLoggedEmail($log, new EnquiryReply('Subject', 'Body'));
    $sender->setJob($job);
    $sender->failed(new RuntimeException('SMTP down'));

    expect($log->refresh()->status)->toBe(EmailStatus::Failed)
        ->and($log->failed_job)->toBe('9f1c-uuid')
        ->and($log->last_error)->toBe('SMTP down');
});

it('sends a failed email again', function () {
    $log = emailLog(['status' => EmailStatus::Failed, 'failed_job' => 'abc', 'last_error' => 'SMTP down']);
    $failer = Mockery::mock(FailedJobProviderInterface::class);
    $failer->shouldReceive('find')->with('abc')->andReturn((object) ['uuid' => 'abc']);
    app()->instance(FailedJobProviderInterface::class, $failer);
    Artisan::shouldReceive('call')->once()->with('queue:retry', ['id' => ['abc']]);

    $this->post("/admin/emails/{$log->id}/resend")->assertSessionHasNoErrors();

    expect($log->refresh()->status)->toBe(EmailStatus::Queued)
        ->and($log->failed_job)->toBeNull()
        ->and($log->last_error)->toBeNull();
});

it('explains when a failed email can no longer be sent again', function () {
    $log = emailLog(['status' => EmailStatus::Failed, 'failed_job' => 'gone']);
    $failer = Mockery::mock(FailedJobProviderInterface::class);
    $failer->shouldReceive('find')->andReturnNull();
    app()->instance(FailedJobProviderInterface::class, $failer);

    $this->post("/admin/emails/{$log->id}/resend")->assertSessionHasErrors('email');
    $this->post('/admin/emails/'.emailLog(['status' => EmailStatus::Sent])->id.'/resend')->assertSessionHasErrors('email');

    expect($log->refresh()->status)->toBe(EmailStatus::Failed);
});
