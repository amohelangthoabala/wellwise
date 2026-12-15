import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { ConfirmAction } from '@/components/admin/confirm-action';
import { selectClass } from '@/components/admin/data-table';
import { StatusBadge } from '@/components/admin/status-badge';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { date, money, textareaClass } from '@/lib/admin';
import type { Option } from '@/types/admin';
import type { RegistrationRow } from './registrations';

type Registration = RegistrationRow & {
    phone: string | null;
    assistanceAmount: number;
    notes: string | null;
    decidedBy: string | null;
    decidedAt: string | null;
    reference: string;
    payments: {
        id: number;
        method: string;
        reference: string | null;
        amount: number;
        by: string | null;
        at: string | null;
    }[];
    emails: {
        id: number;
        subject: string;
        status: string;
        error: string | null;
        at: string | null;
    }[];
};

type EventSummary = {
    id: number;
    title: string;
    fee: number;
    capacity: number | null;
    placesLeft: number | null;
    hasPrivateInstructions: boolean;
};

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="grid grid-cols-[9rem_1fr] gap-2 text-sm">
            <dt className="text-muted-foreground">{label}</dt>
            <dd>{children}</dd>
        </div>
    );
}

function Reason({ error, label }: { error?: string; label: string }) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="reason">{label}</Label>
            <textarea
                id="reason"
                name="reason"
                rows={3}
                className={textareaClass}
            />
            <InputError message={error} />
        </div>
    );
}

export default function RegistrationShow({
    registration: r,
    event,
    paymentMethods,
}: {
    registration: Registration;
    event: EventSummary;
    paymentMethods: Option[];
}) {
    const [assistance, setAssistance] = useState(
        r.assistance === 'full' ? String(event.fee) : '0',
    );
    const open = r.status === 'applied' || r.status === 'waitlisted';
    const full = event.placesLeft === 0;
    const toPay = Math.max(0, event.fee - (Number(assistance) || 0));
    const action = `/admin/registrations/${r.id}/decision`;

    return (
        <>
            <Head title={`${r.name || r.email} · ${event.title}`} />
            <div className="flex max-w-4xl flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-center gap-3">
                    <Button variant="ghost" size="icon" asChild>
                        <Link
                            href={`/admin/events/${event.id}/registrations?view=${r.status === 'declined' || r.status === 'cancelled' ? 'closed' : r.status}`}
                            aria-label="Back to registrations"
                        >
                            <ArrowLeft />
                        </Link>
                    </Button>
                    <h1 className="text-xl font-semibold">
                        {r.name || r.email}
                    </h1>
                    <StatusBadge status={r.status} label={r.statusLabel} />
                    {r.status === 'waitlisted' && (
                        <span className="text-sm text-muted-foreground">
                            Number {r.waitlistPosition} on the waitlist
                        </span>
                    )}
                </div>

                {open && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Decide</CardTitle>
                        </CardHeader>
                        <CardContent className="flex flex-wrap gap-2">
                            <ConfirmAction
                                action={action}
                                label="Approve"
                                title={`Give ${r.name || r.email} a place?`}
                                description={
                                    full
                                        ? 'The event is full. Raise the number of places on the event first, or cancel someone else’s place.'
                                        : event.fee > 0
                                          ? 'They will be emailed how much to pay and how. Once you record their payment, they get the joining details.'
                                          : event.hasPrivateInstructions
                                            ? 'They will be emailed the joining details straight away.'
                                            : 'They will be emailed that they have a place. The event has no joining details yet.'
                                }
                                onOpen={() =>
                                    setAssistance(
                                        r.assistance === 'full'
                                            ? String(event.fee)
                                            : '0',
                                    )
                                }
                            >
                                {(errors) => (
                                    <>
                                        <input
                                            type="hidden"
                                            name="decision"
                                            value="approve"
                                        />
                                        {event.fee > 0 && (
                                            <div className="grid gap-2">
                                                <Label htmlFor="assistance_amount">
                                                    Fee assistance (ZAR)
                                                </Label>
                                                <Input
                                                    id="assistance_amount"
                                                    name="assistance_amount"
                                                    type="number"
                                                    min={0}
                                                    max={event.fee}
                                                    step="0.01"
                                                    value={assistance}
                                                    onChange={(e) =>
                                                        setAssistance(
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                                <p className="text-xs text-muted-foreground">
                                                    They asked for:{' '}
                                                    {r.assistanceLabel.toLowerCase()}
                                                    . They will pay{' '}
                                                    <strong>
                                                        {money('ZAR', toPay)}
                                                    </strong>
                                                    {toPay === 0 &&
                                                        ' and get the joining details now'}
                                                    .
                                                </p>
                                                <InputError
                                                    message={
                                                        errors.assistance_amount
                                                    }
                                                />
                                            </div>
                                        )}
                                    </>
                                )}
                            </ConfirmAction>
                            {r.status === 'applied' && (
                                <ConfirmAction
                                    action={action}
                                    label="Move to waitlist"
                                    variant="outline"
                                    title="Move to the waitlist?"
                                    description="They go to the end of the waitlist. No email is sent; approve them later if a place opens."
                                >
                                    {() => (
                                        <input
                                            type="hidden"
                                            name="decision"
                                            value="waitlist"
                                        />
                                    )}
                                </ConfirmAction>
                            )}
                            <ConfirmAction
                                action={action}
                                label="Decline"
                                destructive
                                title="Decline this application?"
                                description="They will be emailed that there is no place for them this time."
                            >
                                {(errors) => (
                                    <>
                                        <input
                                            type="hidden"
                                            name="decision"
                                            value="decline"
                                        />
                                        <Reason
                                            error={errors.reason}
                                            label="Message to the applicant (optional)"
                                        />
                                    </>
                                )}
                            </ConfirmAction>
                        </CardContent>
                    </Card>
                )}

                {r.status === 'approved' && r.owing && (
                    <Card>
                        <CardHeader>
                            <CardTitle>
                                Payment: {money('ZAR', r.balance ?? 0)} to pay
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-3">
                            <p className="text-sm text-muted-foreground">
                                They were asked to use the reference{' '}
                                <strong className="text-foreground">
                                    {r.reference}
                                </strong>
                                . Record the payment once the money is in your
                                account; they are then emailed the joining
                                details.
                            </p>
                            <div className="flex flex-wrap gap-2">
                                <ConfirmAction
                                    action={`/admin/registrations/${r.id}/payment`}
                                    label="Record payment"
                                    title="Record the fee payment"
                                    description={`Only record ${money('ZAR', r.balance ?? 0)} once you have seen it clear.`}
                                >
                                    {(errors) => (
                                        <>
                                            <div className="grid gap-2">
                                                <Label htmlFor="method">
                                                    Paid by
                                                </Label>
                                                <select
                                                    id="method"
                                                    name="method"
                                                    className={selectClass}
                                                >
                                                    {paymentMethods.map((m) => (
                                                        <option
                                                            key={m.value}
                                                            value={m.value}
                                                        >
                                                            {m.label}
                                                        </option>
                                                    ))}
                                                </select>
                                                <InputError
                                                    message={errors.method}
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="reference">
                                                    Transaction reference
                                                </Label>
                                                <Input
                                                    id="reference"
                                                    name="reference"
                                                    required
                                                />
                                                <InputError
                                                    message={errors.reference}
                                                />
                                            </div>
                                        </>
                                    )}
                                </ConfirmAction>
                                <ConfirmAction
                                    action={`/admin/registrations/${r.id}/payment`}
                                    label="Waive the fee"
                                    variant="outline"
                                    title="Waive the rest of the fee?"
                                    description="They will owe nothing and are emailed the joining details now."
                                >
                                    {() => (
                                        <input
                                            type="hidden"
                                            name="waive"
                                            value="1"
                                        />
                                    )}
                                </ConfirmAction>
                            </div>
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Application</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <dl className="grid gap-2">
                            <Row label="Email">
                                <a
                                    href={`mailto:${r.email}`}
                                    className="underline-offset-4 hover:underline"
                                >
                                    {r.email}
                                </a>
                            </Row>
                            {r.phone && <Row label="Phone">{r.phone}</Row>}
                            <Row label="Applied">
                                {r.applied ? date(r.applied) : ''}
                            </Row>
                            {event.fee > 0 && (
                                <Row label="Fee help asked">
                                    {r.assistanceLabel}
                                </Row>
                            )}
                            {r.assistanceAmount > 0 && (
                                <Row label="Assistance granted">
                                    {money('ZAR', r.assistanceAmount)}
                                </Row>
                            )}
                            {r.status === 'approved' && (
                                <Row label="Payment">
                                    <StatusBadge
                                        status={r.payment}
                                        label={r.paymentLabel}
                                    />
                                </Row>
                            )}
                            {r.decidedAt && (
                                <Row label="Decided">
                                    {date(r.decidedAt)}
                                    {r.decidedBy && ` by ${r.decidedBy}`}
                                </Row>
                            )}
                            <Row label="Their message">
                                {r.message ? (
                                    <span className="whitespace-pre-line">
                                        {r.message}
                                    </span>
                                ) : (
                                    <span className="text-muted-foreground">
                                        None
                                    </span>
                                )}
                            </Row>
                            {r.notes && (
                                <Row label="Notes">
                                    <span className="whitespace-pre-line">
                                        {r.notes}
                                    </span>
                                </Row>
                            )}
                        </dl>
                    </CardContent>
                </Card>

                {r.payments.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Payments</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-2 text-sm">
                            {r.payments.map((p) => (
                                <p key={p.id}>
                                    {money('ZAR', p.amount)} by {p.method}
                                    {p.reference && ` · ${p.reference}`}
                                    <span className="text-muted-foreground">
                                        {' '}
                                        · recorded {p.at ? date(p.at) : ''}
                                        {p.by && ` by ${p.by}`}
                                    </span>
                                </p>
                            ))}
                        </CardContent>
                    </Card>
                )}

                {r.emails.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Emails sent</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-2 text-sm">
                            {r.emails.map((e) => (
                                <p key={e.id} className="flex flex-wrap gap-2">
                                    <span>{e.subject}</span>
                                    <span className="text-muted-foreground">
                                        {e.at ? date(e.at) : ''}
                                    </span>
                                    {(e.status === 'failed' ||
                                        e.status === 'bounced') && (
                                        <StatusBadge
                                            status="rejected"
                                            label={`${e.status === 'failed' ? 'Failed' : 'Bounced'}: ${e.error ?? ''}`}
                                        />
                                    )}
                                    {e.status === 'queued' && (
                                        <StatusBadge
                                            status="pending"
                                            label="Queued"
                                        />
                                    )}
                                </p>
                            ))}
                        </CardContent>
                    </Card>
                )}

                {r.status === 'approved' && (
                    <div>
                        <ConfirmAction
                            action={action}
                            label="Cancel this place"
                            destructive
                            variant="outline"
                            title="Cancel their place?"
                            description="Use this if they withdrew or did not pay. The place opens for someone on the waitlist. No email is sent."
                        >
                            {(errors) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="decision"
                                        value="cancel"
                                    />
                                    <Reason
                                        error={errors.reason}
                                        label="Note for the team (optional)"
                                    />
                                </>
                            )}
                        </ConfirmAction>
                    </div>
                )}
            </div>
        </>
    );
}

RegistrationShow.layout = {
    breadcrumbs: [{ title: 'Events', href: '/admin/events' }],
};
