<?php

use App\Enums\UserRole;
use App\Mail\Staff\StaffInvite;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Mail::fake();
    config(['mail.from.address' => 'hello@wellwisegirlsclub.com', 'mail.from.name' => 'WellWise']);
    $this->owner = User::factory()->create(['role' => UserRole::Owner]);
});

/** The link in the invite email, as the new staff member receives it. */
function inviteLink(User $user): string
{
    $html = (new StaffInvite($user))->render();
    preg_match('/href="([^"]*staff\/invite[^"]*)"/', $html, $match);

    return html_entity_decode($match[1]);
}

it('lets the owner invite staff, who set their own password and sign in', function () {
    $this->actingAs($this->owner)->post('/admin/staff', [
        'name' => 'Kabelo', 'email' => 'Kabelo@WellWiseGirlsClub.com', 'role' => 'orders',
    ])->assertSessionHasNoErrors();

    $kabelo = User::query()->where('email', 'kabelo@wellwisegirlsclub.com')->sole();
    expect($kabelo->role)->toBe(UserRole::Orders)
        ->and($kabelo->email_verified_at)->toBeNull();
    Mail::assertSent(StaffInvite::class, fn (StaffInvite $mail) => $mail->hasTo('kabelo@wellwisegirlsclub.com'));

    auth()->logout();
    $link = inviteLink($kabelo);

    $this->get($link)->assertInertia(fn (Assert $page) => $page->component('auth/accept-invite')->where('email', 'kabelo@wellwisegirlsclub.com'));
    $this->post($link, ['password' => 'a-Long-password-123', 'password_confirmation' => 'a-Long-password-123'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($kabelo);
    expect($kabelo->fresh()->email_verified_at)->not->toBeNull();

    // The link works once.
    auth()->logout();
    $this->get($link)->assertRedirect(route('login'));
});

it('rejects an expired or altered invite link', function () {
    $this->actingAs($this->owner)->post('/admin/staff', ['name' => 'D Taylor', 'email' => 'dtaylor@wellwisegirlsclub.com', 'role' => 'events']);
    $user = User::query()->where('email', 'dtaylor@wellwisegirlsclub.com')->sole();
    auth()->logout();
    $link = inviteLink($user);

    $this->get(str_replace('v=', 'v=x', $link))->assertRedirect(route('login'));

    $this->travel(8)->days();
    $this->get($link)->assertRedirect(route('login'));
});

it('lists staff, changes roles and removes access without deleting the person', function () {
    $staff = User::factory()->create(['role' => UserRole::Events, 'name' => 'D Taylor']);
    User::factory()->create(['role' => null, 'name' => 'A customer']);

    $this->actingAs($this->owner)->get('/admin/staff')->assertInertia(fn (Assert $page) => $page
        ->component('admin/staff/index')
        ->has('staff', 2)
        ->where('staff.0.name', 'D Taylor'));

    $this->put("/admin/staff/{$staff->id}", ['name' => 'Dineo Taylor', 'role' => 'owner'])->assertSessionHasNoErrors();
    expect($staff->fresh()->role)->toBe(UserRole::Owner);

    $this->delete("/admin/staff/{$staff->id}")->assertSessionHasNoErrors();
    expect($staff->fresh())->not->toBeNull()->role->toBeNull();

    // Adding them back restores access with their existing password; no invite needed.
    Mail::fake();
    $this->post('/admin/staff', ['name' => 'Dineo Taylor', 'email' => $staff->email, 'role' => 'events'])->assertSessionHasNoErrors();
    expect($staff->fresh()->role)->toBe(UserRole::Events);
    Mail::assertNothingSent();
});

it('stops the owner changing their own access', function () {
    $this->actingAs($this->owner)->put("/admin/staff/{$this->owner->id}", ['name' => 'Me', 'role' => 'orders'])
        ->assertSessionHasErrors('staff');
    $this->delete("/admin/staff/{$this->owner->id}")->assertSessionHasErrors('staff');

    expect($this->owner->fresh()->role)->toBe(UserRole::Owner);
});

it('keeps the staff page for owners only', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Orders]))
        ->get('/admin/staff')->assertForbidden();
});

it('saves the website sender and reply-to, only from the sending domain', function () {
    $this->actingAs($this->owner)->post('/admin/settings/emails', ['mail_from_address' => 'info@gmail.com'])
        ->assertSessionHasErrors('mail_from_address');

    $this->post('/admin/settings/emails', [
        'mail_from_address' => 'info@wellwisegirlsclub.com',
        'mail_from_name' => 'WellWise Girls Club',
        'mail_reply_to' => 'support@wellwisegirlsclub.com',
    ])->assertSessionHasNoErrors();

    expect(Setting::get('mail_from_address'))->toBe('info@wellwisegirlsclub.com')
        ->and(Setting::get('mail_reply_to'))->toBe('support@wellwisegirlsclub.com');
});

it('sends website emails from the chosen address, keeping an email’s own reply-to', function () {
    Setting::put('mail_from_address', 'info@wellwisegirlsclub.com');
    Setting::put('mail_from_name', 'WellWise Girls Club');
    Setting::put('mail_reply_to', 'support@wellwisegirlsclub.com');
    $mailer = (new MailManager(app()))->mailer('array');

    $mailer->to('someone@example.com')->send(new StaffInvite($this->owner));
    $mailer->raw('About my order', fn ($m) => $m->to('staff@example.com')->replyTo('customer@example.com'));
    [$invite, $enquiry] = array_map(fn ($sent) => $sent->getOriginalMessage(), iterator_to_array($mailer->getSymfonyTransport()->messages()));

    expect($invite->getFrom()[0]->toString())->toBe('"WellWise Girls Club" <info@wellwisegirlsclub.com>')
        ->and($invite->getReplyTo()[0]->getAddress())->toBe('support@wellwisegirlsclub.com')
        ->and($enquiry->getReplyTo())->toHaveCount(1)
        ->and($enquiry->getReplyTo()[0]->getAddress())->toBe('customer@example.com');
});
