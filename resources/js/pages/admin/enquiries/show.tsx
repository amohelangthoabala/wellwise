import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft, Mail, MessageSquare, RefreshCw } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { selectClass } from '@/components/admin/data-table';
import { StatusBadge } from '@/components/admin/status-badge';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { date, textareaClass } from '@/lib/admin';
import type { Option } from '@/types/admin';

type Activity = {
    id: number;
    kind: 'note' | 'reply' | 'change';
    subject: string | null;
    body: string;
    by: string | null;
    at: string | null;
};

type Enquiry = {
    id: number;
    type: string;
    typeLabel: string;
    status: string;
    statusLabel: string;
    organisation: string | null;
    message: string | null;
    details: { label: string; value: string }[];
    quoteAmount: string | null;
    quoteCurrency: string;
    assignedTo: number | null;
    received: string | null;
    customer: { name: string | null; email: string; phone: string | null };
    others: {
        id: number;
        typeLabel: string;
        statusLabel: string;
        received: string | null;
    }[];
    activity: Activity[];
    emailsFailed: number;
};

const kindIcon: Record<Activity['kind'], ReactNode> = {
    reply: <Mail className="size-4" />,
    note: <MessageSquare className="size-4" />,
    change: <RefreshCw className="size-4" />,
};

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="grid grid-cols-[8rem_1fr] gap-2 text-sm">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="break-words">{children}</dd>
        </div>
    );
}

/** Two tabs over one box: email the sender, or leave a note only staff see. */
function Compose({
    enquiry,
    replySubject,
}: {
    enquiry: Enquiry;
    replySubject: string;
}) {
    const [mode, setMode] = useState<'reply' | 'note'>('reply');
    const greeting = enquiry.customer.name
        ? `Dear ${enquiry.customer.name.split(' ')[0]},\n\n`
        : '';

    return (
        <Card>
            <CardHeader className="flex-row gap-1">
                {(['reply', 'note'] as const).map((m) => (
                    <Button
                        key={m}
                        type="button"
                        size="sm"
                        variant={mode === m ? 'secondary' : 'ghost'}
                        aria-pressed={mode === m}
                        onClick={() => setMode(m)}
                    >
                        {m === 'reply' ? 'Reply by email' : 'Add a note'}
                    </Button>
                ))}
            </CardHeader>
            <CardContent>
                <Form
                    key={mode}
                    action={`/admin/enquiries/${enquiry.id}/${mode === 'reply' ? 'reply' : 'notes'}`}
                    method="post"
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    className="grid gap-3"
                >
                    {({ errors, processing }) => (
                        <>
                            {mode === 'reply' && (
                                <>
                                    <p className="text-sm text-muted-foreground">
                                        To {enquiry.customer.email}. Their
                                        answer comes back to the WellWise
                                        contact email.
                                    </p>
                                    <div className="grid gap-2">
                                        <Label htmlFor="subject">Subject</Label>
                                        <Input
                                            id="subject"
                                            name="subject"
                                            defaultValue={replySubject}
                                            required
                                        />
                                        <InputError message={errors.subject} />
                                    </div>
                                </>
                            )}
                            <div className="grid gap-2">
                                <Label htmlFor="body">
                                    {mode === 'reply'
                                        ? 'Message'
                                        : 'Note (only staff see this)'}
                                </Label>
                                <textarea
                                    id="body"
                                    name="body"
                                    rows={mode === 'reply' ? 8 : 3}
                                    required
                                    defaultValue={
                                        mode === 'reply' ? greeting : ''
                                    }
                                    className={textareaClass}
                                />
                                <InputError message={errors.body} />
                            </div>
                            <div>
                                <Button type="submit" disabled={processing}>
                                    {mode === 'reply'
                                        ? 'Send reply'
                                        : 'Save note'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </CardContent>
        </Card>
    );
}

function Manage({
    enquiry,
    statuses,
    staff,
}: {
    enquiry: Enquiry;
    statuses: Option[];
    staff: Option[];
}) {
    const [status, setStatus] = useState(enquiry.status);

    return (
        <Card>
            <CardHeader>
                <CardTitle>Handling</CardTitle>
            </CardHeader>
            <CardContent>
                <Form
                    action={`/admin/enquiries/${enquiry.id}`}
                    method="patch"
                    options={{ preserveScroll: true }}
                    className="grid gap-3"
                >
                    {({ errors, processing, isDirty }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="status">Status</Label>
                                <select
                                    id="status"
                                    name="status"
                                    value={status}
                                    onChange={(e) => setStatus(e.target.value)}
                                    className={selectClass}
                                >
                                    {statuses.map((s) => (
                                        <option key={s.value} value={s.value}>
                                            {s.label}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.status} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="assigned_to">Assigned to</Label>
                                <select
                                    id="assigned_to"
                                    name="assigned_to"
                                    defaultValue={
                                        enquiry.assignedTo
                                            ? String(enquiry.assignedTo)
                                            : ''
                                    }
                                    className={selectClass}
                                >
                                    <option value="">Nobody</option>
                                    {staff.map((s) => (
                                        <option key={s.value} value={s.value}>
                                            {s.label}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.assigned_to} />
                            </div>
                            {(enquiry.type === 'bulk' ||
                                enquiry.type === 'partnership' ||
                                status === 'quoted' ||
                                enquiry.quoteAmount !== null) && (
                                <div className="grid gap-2">
                                    <Label htmlFor="quote_amount">
                                        Amount quoted
                                    </Label>
                                    <div className="flex gap-2">
                                        <select
                                            aria-label="Quote currency"
                                            name="quote_currency"
                                            defaultValue={enquiry.quoteCurrency}
                                            className={`${selectClass} w-24`}
                                        >
                                            <option>ZAR</option>
                                            <option>LSL</option>
                                        </select>
                                        <Input
                                            id="quote_amount"
                                            name="quote_amount"
                                            type="number"
                                            min={0}
                                            step="0.01"
                                            defaultValue={
                                                enquiry.quoteAmount ?? ''
                                            }
                                        />
                                    </div>
                                    <InputError message={errors.quote_amount} />
                                </div>
                            )}
                            <div className="flex items-center gap-3">
                                <Button
                                    type="submit"
                                    variant="outline"
                                    disabled={processing}
                                >
                                    Save
                                </Button>
                                {isDirty && (
                                    <span className="text-xs text-muted-foreground">
                                        Unsaved
                                    </span>
                                )}
                            </div>
                        </>
                    )}
                </Form>
            </CardContent>
        </Card>
    );
}

export default function EnquiryShow({
    enquiry,
    statuses,
    staff,
    replySubject,
}: {
    enquiry: Enquiry;
    statuses: Option[];
    staff: Option[];
    replySubject: string;
}) {
    const from = enquiry.customer.name || enquiry.customer.email;

    return (
        <>
            <Head title={`${enquiry.typeLabel} · ${from}`} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-center gap-3">
                    <Button variant="ghost" size="icon" asChild>
                        <Link
                            href="/admin/enquiries"
                            aria-label="Back to enquiries"
                        >
                            <ArrowLeft />
                        </Link>
                    </Button>
                    <h1 className="text-xl font-semibold">
                        {enquiry.organisation
                            ? `${enquiry.organisation} · ${from}`
                            : from}
                    </h1>
                    <StatusBadge
                        status={enquiry.status}
                        label={enquiry.statusLabel}
                    />
                    <span className="text-sm text-muted-foreground">
                        {enquiry.typeLabel}
                        {enquiry.received && ` · ${date(enquiry.received)}`}
                    </span>
                </div>

                <div className="grid items-start gap-4 lg:grid-cols-[1fr_20rem]">
                    <div className="grid gap-4">
                        <Card>
                            <CardHeader>
                                <CardTitle>Their message</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-4">
                                {enquiry.message ? (
                                    <p className="text-sm whitespace-pre-line">
                                        {enquiry.message}
                                    </p>
                                ) : (
                                    <p className="text-sm text-muted-foreground">
                                        No message, only the details below.
                                    </p>
                                )}
                                {enquiry.details.length > 0 && (
                                    <dl className="grid gap-2 border-t pt-4">
                                        {enquiry.details.map((d) => (
                                            <Row key={d.label} label={d.label}>
                                                <span className="whitespace-pre-line">
                                                    {d.value}
                                                </span>
                                            </Row>
                                        ))}
                                    </dl>
                                )}
                            </CardContent>
                        </Card>

                        <Compose
                            enquiry={enquiry}
                            replySubject={replySubject}
                        />

                        {enquiry.emailsFailed > 0 && (
                            <p className="text-sm text-red-600">
                                {enquiry.emailsFailed} email
                                {enquiry.emailsFailed === 1 ? '' : 's'} about
                                this enquiry failed to send. Check the address,
                                or contact them another way.
                            </p>
                        )}

                        <Card>
                            <CardHeader>
                                <CardTitle>History</CardTitle>
                            </CardHeader>
                            <CardContent>
                                {enquiry.activity.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        Nothing yet.
                                    </p>
                                ) : (
                                    <ol className="grid gap-4">
                                        {enquiry.activity.map((a) => (
                                            <li
                                                key={a.id}
                                                className="flex gap-3 text-sm"
                                            >
                                                <span className="mt-0.5 text-muted-foreground">
                                                    {kindIcon[a.kind]}
                                                </span>
                                                <div className="grid gap-1">
                                                    <p className="text-xs text-muted-foreground">
                                                        {a.kind === 'reply'
                                                            ? 'Email sent'
                                                            : a.kind === 'note'
                                                              ? 'Note'
                                                              : 'Changed'}
                                                        {a.by && ` by ${a.by}`}
                                                        {a.at &&
                                                            ` · ${date(a.at)}`}
                                                    </p>
                                                    {a.subject && (
                                                        <p className="font-medium">
                                                            {a.subject}
                                                        </p>
                                                    )}
                                                    <p className="whitespace-pre-line">
                                                        {a.body}
                                                    </p>
                                                </div>
                                            </li>
                                        ))}
                                    </ol>
                                )}
                            </CardContent>
                        </Card>
                    </div>

                    <div className="grid gap-4">
                        <Manage
                            key={`${enquiry.status}-${enquiry.assignedTo}-${enquiry.quoteAmount}`}
                            enquiry={enquiry}
                            statuses={statuses}
                            staff={staff}
                        />
                        <Card>
                            <CardHeader>
                                <CardTitle>Contact</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <dl className="grid gap-2">
                                    {enquiry.customer.name && (
                                        <Row label="Name">
                                            {enquiry.customer.name}
                                        </Row>
                                    )}
                                    <Row label="Email">
                                        <a
                                            href={`mailto:${enquiry.customer.email}`}
                                            className="underline-offset-4 hover:underline"
                                        >
                                            {enquiry.customer.email}
                                        </a>
                                    </Row>
                                    {enquiry.customer.phone && (
                                        <Row label="Phone">
                                            {enquiry.customer.phone}
                                        </Row>
                                    )}
                                </dl>
                                {enquiry.others.length > 0 && (
                                    <div className="mt-4 grid gap-1 border-t pt-4 text-sm">
                                        <p className="text-muted-foreground">
                                            Their other enquiries
                                        </p>
                                        {enquiry.others.map((o) => (
                                            <Link
                                                key={o.id}
                                                href={`/admin/enquiries/${o.id}`}
                                                className="underline-offset-4 hover:underline"
                                            >
                                                {o.typeLabel} · {o.statusLabel}
                                                {o.received &&
                                                    ` · ${date(o.received)}`}
                                            </Link>
                                        ))}
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </>
    );
}

EnquiryShow.layout = {
    breadcrumbs: [{ title: 'Enquiries', href: '/admin/enquiries' }],
};
