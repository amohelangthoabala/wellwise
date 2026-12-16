<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentMethod;
use App\Models\Setting;
use App\Support\MoPay\OnlinePayments;
use App\Support\ShopReadiness;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Owner-only site settings, saved one section at a time. */
class SettingsController extends AdminController
{
    /** Uploadable files: setting key => [validation rules, label]. */
    private const FILES = [
        'logo' => [['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], 'Logo'],
        'portrait' => [['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'], 'Founder portrait'],
        'partnership_document' => [['file', 'mimes:pdf', 'max:20480'], 'Partnership document'],
    ];

    /** Methods customers pay by hand; card payments are not offered yet. */
    private const MANUAL_METHODS = [PaymentMethod::Eft, PaymentMethod::Mpesa, PaymentMethod::Ecocash];

    public function edit(): Response
    {
        $value = fn (string $key, mixed $default = '') => Setting::get($key, $default);
        $instructions = $value('payment_instructions', []);

        return Inertia::render('admin/settings/index', [
            'settings' => [
                'sales_open' => $value('sales_open', false) === true,
                'announcement' => $value('announcement'),
                'headline' => $value('headline'),
                'contact_email' => $value('contact_email'),
                'mail_from_address' => $value('mail_from_address'),
                'mail_from_name' => $value('mail_from_name'),
                'mail_reply_to' => $value('mail_reply_to'),
                'whatsapp' => $value('whatsapp'),
                'instagram' => $value('instagram'),
                'facebook' => $value('facebook'),
                'reservation_hours' => $value('reservation_hours', 48),
                'download_link_hours' => $value('download_link_hours', 72),
                'download_link_uses' => $value('download_link_uses', 3),
            ],
            'payments' => array_map(fn (PaymentMethod $m) => [
                'value' => $m->value,
                'label' => $m->label(),
                'instructions' => is_array($instructions) ? (string) ($instructions[$m->value] ?? '') : '',
            ], self::MANUAL_METHODS),
            'files' => collect(self::FILES)->map(fn (array $file, string $key) => [
                'key' => $key,
                'label' => $file[1],
                'url' => filled($value($key)) ? (string) $value($key) : null,
                'pdf' => $key === 'partnership_document',
            ])->values(),
            'readiness' => ShopReadiness::checks(),
            'onlinePayments' => OnlinePayments::enabled(),
            'mailDefaults' => [
                'address' => (string) config('mail.from.address'),
                'name' => (string) config('mail.from.name'),
                'domain' => self::mailDomain(),
            ],
        ]);
    }

    public function update(Request $request, string $section): RedirectResponse
    {
        match ($section) {
            'shop' => $this->saveShop($request),
            'payments' => $this->savePayments($request),
            'orders' => $this->saveValues($request->validate([
                'reservation_hours' => ['required', 'integer', 'min:1', 'max:336'],
                'download_link_hours' => ['required', 'integer', 'min:1', 'max:2160'],
                'download_link_uses' => ['required', 'integer', 'min:1', 'max:50'],
            ]), cast: 'int'),
            'contact' => $this->saveValues($request->validate([
                'contact_email' => ['nullable', 'email', 'max:254'],
                'whatsapp' => ['nullable', 'string', 'max:32', 'regex:/^\+?[\d\s()-]{7,}$/'],
                'instagram' => ['nullable', 'url:https', 'max:255'],
                'facebook' => ['nullable', 'url:https', 'max:255'],
            ], [
                'whatsapp.regex' => 'Enter the number with its country code, e.g. +266 5800 0000.',
                'url' => 'Paste the full https:// address of the page.',
            ])),
            'emails' => $this->saveValues($request->validate([
                // Resend only sends from the domain set up there.
                'mail_from_address' => ['nullable', 'email', 'max:254', 'ends_with:@'.self::mailDomain()],
                'mail_from_name' => ['nullable', 'string', 'max:100'],
                'mail_reply_to' => ['nullable', 'email', 'max:254'],
            ], [
                'mail_from_address.ends_with' => 'Emails can only be sent from an @'.self::mailDomain().' address.',
            ])),
            'files' => $this->saveFile($request),
            default => abort(404),
        };

        $this->toast('Settings saved.');

        return back();
    }

    private function saveShop(Request $request): void
    {
        $data = $request->validate([
            'sales_open' => ['boolean'],
            'announcement' => ['nullable', 'string', 'max:200'],
            'headline' => ['nullable', 'string', 'max:200'],
        ]);
        $open = $request->boolean('sales_open');

        if ($open && Setting::get('sales_open') !== true && ($missing = ShopReadiness::missing()) !== []) {
            throw ValidationException::withMessages(['sales_open' => 'Before opening the shop, add: '.implode('; ', array_map('lcfirst', $missing)).'.']);
        }

        $this->saveValues([...$data, 'sales_open' => $open]);
    }

    private function savePayments(Request $request): void
    {
        $rules = [];

        foreach (self::MANUAL_METHODS as $method) {
            $rules["instructions.{$method->value}"] = ['nullable', 'string', 'max:2000'];
        }

        $data = $request->validate($rules);
        $instructions = [];

        foreach (self::MANUAL_METHODS as $method) {
            $instructions[$method->value] = trim((string) ($data['instructions'][$method->value] ?? ''));
        }

        // Taking away the last way to pay would leave an open shop unable to take orders.
        if (Setting::get('sales_open') === true && array_filter($instructions) === []) {
            throw ValidationException::withMessages(['instructions' => 'The shop is open, so keep at least one way to pay, or close sales first.']);
        }

        Setting::put('payment_instructions', $instructions);
    }

    private function saveFile(Request $request): void
    {
        $key = $request->string('key')->value();
        abort_unless(array_key_exists($key, self::FILES), 404);

        $request->validate(['file' => ['required_unless:remove,1', 'nullable', ...self::FILES[$key][0]]]);

        $old = (string) Setting::get($key, '');

        if (str_starts_with($old, '/storage/')) {
            Storage::disk('public')->delete(substr($old, strlen('/storage/')));
        }

        $file = $request->file('file');
        $path = $file && ! $request->boolean('remove') ? $file->store('site', 'public') : false;

        Setting::put($key, $path ? '/storage/'.$path : '');
    }

    /** The domain the website sends from, as set up in Resend (MAIL_FROM_ADDRESS in .env). */
    private static function mailDomain(): string
    {
        return strtolower(substr(strrchr((string) config('mail.from.address'), '@') ?: '@', 1));
    }

    /** @param  array<string, mixed>  $values */
    private function saveValues(array $values, ?string $cast = null): void
    {
        foreach ($values as $key => $value) {
            Setting::put($key, match (true) {
                $cast === 'int' => (int) $value,
                is_string($value) => trim($value),
                $value === null => '',
                default => $value,
            });
        }
    }
}
