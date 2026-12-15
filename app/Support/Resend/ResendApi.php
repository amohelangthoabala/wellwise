<?php

namespace App\Support\Resend;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * The parts of Resend's API the inbox reads. Sending goes through Laravel's own Resend mail driver.
 *
 * @see https://resend.com/docs/api-reference/emails/retrieve-received-email
 */
class ResendApi
{
    /**
     * A received email with its body and headers.
     *
     * @return array<array-key, mixed>
     */
    public function receivedEmail(string $id): array
    {
        return $this->json("emails/receiving/{$id}");
    }

    /**
     * The files of a received email, each with a download link that works for about an hour.
     *
     * @return list<array<array-key, mixed>>
     */
    public function receivedAttachments(string $emailId): array
    {
        $files = [];
        $after = null;

        do {
            $page = $this->json("emails/receiving/{$emailId}/attachments", array_filter(['limit' => 100, 'after' => $after]));
            $data = is_array($page['data'] ?? null) ? array_values(array_filter($page['data'], 'is_array')) : [];
            $files = [...$files, ...$data];
            $last = end($data);
            $after = is_array($last) && is_string($last['id'] ?? null) ? $last['id'] : null;
        } while (($page['has_more'] ?? false) === true && $after !== null);

        return $files;
    }

    public function download(string $url): string
    {
        return Http::timeout(60)->get($url)->throw()->body();
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<array-key, mixed>
     */
    private function json(string $path, array $query = []): array
    {
        $data = $this->client()->get($path, $query)->throw()->json();

        if (! is_array($data)) {
            throw new RuntimeException("Resend returned an unexpected answer for {$path}.");
        }

        return $data;
    }

    private function client(): PendingRequest
    {
        $key = config('services.resend.key');

        if (! is_string($key) || $key === '') {
            throw new RuntimeException('RESEND_API_KEY is not set, so received emails cannot be fetched.');
        }

        // Resend refuses requests without a User-Agent.
        return Http::baseUrl('https://api.resend.com')
            ->withToken($key)
            ->withUserAgent('WellWise/1.0')
            ->acceptJson()
            ->timeout(30)
            ->retry(2, 500, throw: false);
    }
}
