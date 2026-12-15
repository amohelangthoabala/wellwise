<?php

namespace App\Http\Controllers\Site;

use App\Actions\Site\RecordCustomer;
use App\Enums\ConsentType;
use App\Enums\EnquiryType;
use App\Http\Controllers\Controller;
use App\Mail\Enquiries\EnquiryReceived;
use App\Models\Setting;
use App\Support\Mailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EnquiryController extends Controller
{
    /** Fields each form collects beyond name, email and message; stored in enquiries.details. */
    private const EXTRA = [
        'contact' => [],
        'volunteer' => ['country' => ['required', 'string', 'max:64']],
        'partnership' => [
            'organisation' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:64'],
            'interest' => ['required', 'in:Request a meeting,Submit a proposal,Sponsor a programme'],
        ],
        'bulk' => [
            'organisation' => ['required', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:32'],
            'country' => ['required', 'string', 'max:64'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'beneficiaries' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date', 'after:today'],
            'requirements' => ['nullable', 'string', 'max:1400'],
        ],
    ];

    public function store(Request $request, RecordCustomer $customers, string $type): RedirectResponse
    {
        abort_unless(array_key_exists($type, self::EXTRA), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:254'],
            'message' => ['nullable', 'string', 'max:1400'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'max:0'],
            ...self::EXTRA[$type],
        ]);

        $customer = $customers->handle(ConsentType::Privacy, $type.'_form');

        $enquiry = $customer->enquiries()->create([
            'type' => EnquiryType::from($type),
            'organisation' => $data['organisation'] ?? null,
            'message' => $data['message'] ?? null,
            'details' => collect($data)->only(array_keys(self::EXTRA[$type]))->except('organisation')->all() ?: null,
        ]);

        $inbox = Setting::get('contact_email');

        if (filter_var($inbox, FILTER_VALIDATE_EMAIL)) {
            Mailer::send((string) $inbox, new EnquiryReceived($enquiry->setRelation('customer', $customer)), $enquiry);
        }

        return back()->with('form', $type)->with('status', 'Thank you. Your request was received.');
    }
}
