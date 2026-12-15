<?php

namespace App\Actions\Orders;

use App\Models\Entitlement;
use App\Models\Setting;
use Illuminate\Support\Str;

/**
 * Creates a time- and use-limited download link for an e-book the customer owns.
 * Only a hash of the token is stored; the returned URL is the one place the token exists.
 */
class IssueDownloadLink
{
    public function handle(Entitlement $entitlement): string
    {
        $token = Str::random(48);

        $entitlement->downloadLinks()->create([
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addHours((int) Setting::get('download_link_hours', 72)),
            'max_uses' => (int) Setting::get('download_link_uses', 3),
        ]);

        return route('site.download', $token);
    }
}
