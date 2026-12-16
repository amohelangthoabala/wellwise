<?php

namespace App\Mail\Staff;

use App\Mail\LoggedMail;
use App\Models\User;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\URL;

/** Invites a new staff member to set their password. The link works once, for seven days. */
class StaffInvite extends LoggedMail
{
    public function __construct(public User $user, public ?string $invitedBy = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'You have been added to the WellWise admin');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.staff.invite', with: [
            'url' => URL::temporarySignedRoute('staff.invite', now()->addDays(7), [
                'user' => $this->user->id,
                // Changes once a password is chosen, so the link cannot be used twice.
                'v' => self::version($this->user),
            ]),
            'role' => $this->user->role?->label(),
        ]);
    }

    public static function version(User $user): string
    {
        return substr(hash('sha256', $user->password), 0, 16);
    }
}
