<?php

use App\Enums\EnquiryActivityKind;
use App\Enums\EnquiryStatus;
use App\Enums\EnquiryType;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\EmailLog;
use App\Models\Enquiry;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\WellWiseSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(WellWiseSeeder::class);
    $this->staff = User::factory()->create(['role' => UserRole::Events, 'name' => 'Lineo']);
    $this->actingAs($this->staff);
});

function enquiry(EnquiryType $type = EnquiryType::Contact, EnquiryStatus $status = EnquiryStatus::New, string $email = 'sender@example.com'): Enquiry
{
    return Customer::query()->firstOrCreate(['email' => $email], ['name' => 'Palesa Mokoena'])->enquiries()->create([
        'type' => $type,
        'status' => $status,
        'message' => 'Hello there',
        'organisation' => $type === EnquiryType::Bulk ? 'Maseru High' : null,
        'details' => $type === EnquiryType::Bulk ? ['quantity' => 120] : null,
    ]);
}

it('is open to every staff member, but not to other users', function () {
    $this->get('/admin/enquiries')->assertOk();
    $this->actingAs(User::factory()->create(['role' => UserRole::Orders]))->get('/admin/enquiries')->assertOk();
    $this->actingAs(User::factory()->create(['role' => null]))->get('/admin/enquiries')->assertForbidden();
});

it('alerts the inbox when a form is sent, with replies going to the sender', function () {
    Setting::put('contact_email', 'hello@example.com');

    $this->post('/enquiries/contact', ['name' => 'Thabo', 'email' => 'thabo@example.com', 'message' => 'Hi', 'consent' => '1'])
        ->assertSessionHasNoErrors();

    $log = EmailLog::query()->sole();
    expect($log->recipient)->toBe('hello@example.com')
        ->and($log->subject)->toBe('New contact enquiry from Thabo')
        ->and($log->related_type)->toBe('enquiry');
});

it('still accepts the form when no contact email is set', function () {
    $this->post('/enquiries/contact', ['name' => 'Thabo', 'email' => 'thabo@example.com', 'consent' => '1'])->assertSessionHasNoErrors();

    expect(Enquiry::query()->count())->toBe(1)->and(EmailLog::query()->count())->toBe(0);
});

it('lists open enquiries, and those assigned to me', function () {
    enquiry();
    enquiry(EnquiryType::Bulk, EnquiryStatus::Closed);
    enquiry(EnquiryType::Partnership, EnquiryStatus::InProgress)->update(['assigned_to' => $this->staff->id]);

    $this->get('/admin/enquiries')->assertInertia(fn (Assert $page) => $page
        ->component('admin/enquiries/index')
        ->has('enquiries.data', 2)
        ->where('views.1.count', 1));

    $this->get('/admin/enquiries?view=closed&type=bulk')->assertInertia(fn (Assert $page) => $page
        ->has('enquiries.data', 1)
        ->where('enquiries.data.0.organisation', 'Maseru High'));

    $this->get('/admin/enquiries?view=all&search=Palesa')->assertInertia(fn (Assert $page) => $page->has('enquiries.data', 3));
});

it('replies by email, keeps a copy and takes ownership of new enquiries', function () {
    Setting::put('contact_email', 'hello@example.com');
    $enquiry = enquiry();

    $this->post("/admin/enquiries/{$enquiry->id}/reply", ['subject' => 'Re: talks', 'body' => "Dear Palesa,\n\nYes we do."])
        ->assertSessionHasNoErrors();

    $enquiry->refresh();
    expect($enquiry->status)->toBe(EnquiryStatus::InProgress)
        ->and($enquiry->assigned_to)->toBe($this->staff->id)
        ->and(EmailLog::query()->where('recipient', 'sender@example.com')->sole()->subject)->toBe('Re: talks')
        ->and($enquiry->activities()->sole()->kind)->toBe(EnquiryActivityKind::Reply);

    $this->post("/admin/enquiries/{$enquiry->id}/reply", ['subject' => 'x', 'body' => ''])->assertSessionHasErrors('body');
});

it('adds private notes', function () {
    $enquiry = enquiry();

    $this->post("/admin/enquiries/{$enquiry->id}/notes", ['body' => 'Called her back'])->assertSessionHasNoErrors();

    expect($enquiry->activities()->sole()->body)->toBe('Called her back')
        ->and(EmailLog::query()->count())->toBe(0)
        ->and($enquiry->refresh()->status)->toBe(EnquiryStatus::New);
});

it('records status, owner and quote changes in the history', function () {
    $enquiry = enquiry(EnquiryType::Bulk);
    $owner = User::factory()->create(['role' => UserRole::Owner, 'name' => 'Kabelo']);

    $this->patch("/admin/enquiries/{$enquiry->id}", ['status' => 'quoted', 'assigned_to' => $owner->id])
        ->assertSessionHasErrors('quote_amount');

    $this->patch("/admin/enquiries/{$enquiry->id}", ['status' => 'quoted', 'assigned_to' => $owner->id, 'quote_amount' => '18000', 'quote_currency' => 'LSL'])
        ->assertSessionHasNoErrors();

    $enquiry->refresh();
    expect($enquiry->status)->toBe(EnquiryStatus::Quoted)
        ->and($enquiry->quote_currency)->toBe('LSL')
        ->and($enquiry->activities()->sole()->body)->toBe('Status: Quoted · Assigned to Kabelo · Quoted LSL 18,000.00');

    $this->patch("/admin/enquiries/{$enquiry->id}", ['status' => 'quoted', 'assigned_to' => $owner->id, 'quote_amount' => '18000', 'quote_currency' => 'LSL']);
    expect($enquiry->activities()->count())->toBe(1);

    $customer = User::factory()->create(['role' => null]);
    $this->patch("/admin/enquiries/{$enquiry->id}", ['status' => 'won', 'assigned_to' => $customer->id])->assertSessionHasErrors('assigned_to');
});

it('shows the full enquiry with the sender’s other enquiries', function () {
    $enquiry = enquiry(EnquiryType::Bulk);
    enquiry();

    $this->get("/admin/enquiries/{$enquiry->id}")->assertInertia(fn (Assert $page) => $page
        ->component('admin/enquiries/show')
        ->where('enquiry.details.0', ['label' => 'Copies', 'value' => '120'])
        ->has('enquiry.others', 1)
        ->where('replySubject', 'Re: your bulk order enquiry to WellWise'));
});
