<?php

namespace App\Http\Controllers\Site;

use App\Actions\Site\RecordCustomer;
use App\Enums\ConsentType;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function store(Request $request, RecordCustomer $customers): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'max:0'],
        ]);

        $customers->handle(ConsentType::Marketing, 'newsletter');

        return back()->with('form', 'newsletter')->with('status', 'Thank you. You are subscribed.');
    }
}
