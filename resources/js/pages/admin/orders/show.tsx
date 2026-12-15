import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft, ExternalLink, FileText } from 'lucide-react';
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

type Payment = {
    id: number;
    method: string;
    reference: string | null;
    amount: number;
    currency: string;
    status: string;
    statusLabel: string;
    submitted: string;
    proofUrl: string | null;
    checkedBy: string | null;
    checkedAt: string | null;
    rejectionReason: string | null;
};

type Order = {
    number: string;
    status: string;
    statusLabel: string;
    fulfilment: string;
    fulfilmentLabel: string;
    fulfilmentNote: string | null;
    placed: string;
    paidAt: string | null;
    reservedUntil: string | null;
    currency: string;
    country: string;
    subtotal: number;
    discount: number;
    discountCode: string | null;
    shipping: number;
    total: number;
    physical: boolean;
    notes: string | null;
    items: {
        id: number;
        title: string;
        digital: boolean;
        quantity: number;
        unit: number;
        total: number;
    }[];
    customer: { name: string | null; email: string; phone: string | null };
    shippingTo: {
        method: string | null;
        name: string | null;
        phone: string | null;
        address: string;
    } | null;
    payments: Payment[];
    emails: {
        id: number;
        subject: string;
        recipient: string;
        status: string;
        error: string | null;
        at: string | null;
    }[];
    publicUrl: string;
};

function Reason({
    error,
    label = 'Reason (sent to the customer)',
}: {
    error?: string;
    label?: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="reason">{label}</Label>
            <textarea
                id="reason"
                name="reason"
                required
                maxLength={500}
                className={textareaClass}
            />
            <InputError message={error} />
        </div>
    );
}

export default function OrderShow({
    order,
    paymentMethods,
    fulfilmentStatuses,
}: {
    order: Order;
    paymentMethods: Option[];
    fulfilmentStatuses: Option[];
}) {
    const unpaid = ['awaiting_payment', 'payment_submitted'].includes(
        order.status,
    );
    const canRecordPayment =
        ['awaiting_payment', 'expired'].includes(order.status) &&
        !order.payments.some((p) => p.status === 'submitted');
    const m = (value: number) => money(order.currency, value);

    return (
        <>
            <Head title={`Order ${order.number}`} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <Button variant="ghost" size="icon" asChild>
                            <Link
                                href="/admin/orders"
                                aria-label="Back to orders"
                            >
                                <ArrowLeft />
                            </Link>
                        </Button>
                        <div>
                            <h1 className="flex items-center gap-2 text-xl font-semibold">
                                Order {order.number}
                                <StatusBadge
                                    status={order.status}
                                    label={order.statusLabel}
                                />
                                {order.status === 'paid' && order.physical && (
                                    <StatusBadge
                                        status={order.fulfilment}
                                        label={order.fulfilmentLabel}
                                    />
                                )}
                            </h1>
                            <p className="text-sm text-muted-foreground">
                                Placed {date(order.placed)} · {order.country}
                                {order.status === 'awaiting_payment' &&
                                    order.reservedUntil &&
                                    ` · stock held until ${date(order.reservedUntil)}`}
                                {order.paidAt &&
                                    ` · paid ${date(order.paidAt)}`}
                            </p>
                        </div>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <a
                                href={order.publicUrl}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <ExternalLink /> Customer’s view
                            </a>
                        </Button>
                        {unpaid && (
                            <ConfirmAction
                                action={`/admin/orders/${order.number}/cancel`}
                                label="Cancel order"
                                title={`Cancel order ${order.number}?`}
                                description="The held stock goes back on the shelf and the customer is emailed your reason. This cannot be undone."
                                destructive
                            >
                                {(errors) => <Reason error={errors.reason} />}
                            </ConfirmAction>
                        )}
                    </div>
                </div>

                <div className="grid gap-4 lg:grid-cols-3">
                    <div className="space-y-4 lg:col-span-2">
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">
                                    Payments
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                {order.payments.length === 0 && (
                                    <p className="text-sm text-muted-foreground">
                                        The customer has not sent a payment
                                        reference yet.
                                    </p>
                                )}
                                {order.payments.map((payment) => (
                                    <div
                                        key={payment.id}
                                        className="space-y-3 rounded-lg border p-4"
                                    >
                                        <div className="flex flex-wrap items-start justify-between gap-2">
                                            <div>
                                                <div className="font-medium">
                                                    {payment.method} ·{' '}
                                                    {payment.reference ??
                                                        'no reference'}
                                                </div>
                                                <div className="text-sm text-muted-foreground">
                                                    {money(
                                                        payment.currency,
                                                        payment.amount,
                                                    )}{' '}
                                                    · sent{' '}
                                                    {date(payment.submitted)}
                                                    {payment.checkedBy &&
                                                        ` · checked by ${payment.checkedBy}, ${date(payment.checkedAt)}`}
                                                </div>
                                                {payment.rejectionReason && (
                                                    <div className="text-sm text-red-600 dark:text-red-400">
                                                        {
                                                            payment.rejectionReason
                                                        }
                                                    </div>
                                                )}
                                            </div>
                                            <StatusBadge
                                                status={payment.status}
                                                label={payment.statusLabel}
                                            />
                                        </div>
                                        <div className="flex flex-wrap gap-2">
                                            {payment.proofUrl && (
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <a
                                                        href={payment.proofUrl}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                    >
                                                        <FileText /> Proof of
                                                        payment
                                                    </a>
                                                </Button>
                                            )}
                                            {payment.status === 'submitted' && (
                                                <>
                                                    <ConfirmAction
                                                        action={`/admin/payments/${payment.id}/confirm`}
                                                        label="Confirm payment"
                                                        title="Confirm this payment?"
                                                        description={`Only confirm once ${money(payment.currency, payment.amount)} with reference ${payment.reference ?? '—'} shows as cleared in the ${payment.method} account. The customer is emailed, and e-books are unlocked.`}
                                                        confirmLabel="Funds have cleared"
                                                    />
                                                    <ConfirmAction
                                                        action={`/admin/payments/${payment.id}/reject`}
                                                        label="Reject"
                                                        title="Reject this payment?"
                                                        description="The order goes back to awaiting payment with a fresh hold, and the customer is emailed your reason."
                                                        destructive
                                                    >
                                                        {(errors) => (
                                                            <Reason
                                                                error={
                                                                    errors.reason
                                                                }
                                                            />
                                                        )}
                                                    </ConfirmAction>
                                                </>
                                            )}
                                        </div>
                                    </div>
                                ))}
                                {canRecordPayment && (
                                    <ConfirmAction
                                        action={`/admin/orders/${order.number}/payments`}
                                        label="Record a payment"
                                        variant="outline"
                                        title="Record a payment you received"
                                        description={`Use this when ${m(order.total)} has cleared but the customer did not send the reference. The order is marked paid straight away.`}
                                        confirmLabel="Record and mark paid"
                                    >
                                        {(errors) => (
                                            <>
                                                <div className="grid gap-2">
                                                    <Label htmlFor="method">
                                                        Method
                                                    </Label>
                                                    <select
                                                        id="method"
                                                        name="method"
                                                        required
                                                        className={selectClass}
                                                    >
                                                        {paymentMethods.map(
                                                            (o) => (
                                                                <option
                                                                    key={
                                                                        o.value
                                                                    }
                                                                    value={
                                                                        o.value
                                                                    }
                                                                >
                                                                    {o.label}
                                                                </option>
                                                            ),
                                                        )}
                                                    </select>
                                                    <InputError
                                                        message={errors.method}
                                                    />
                                                </div>
                                                <div className="grid gap-2">
                                                    <Label htmlFor="reference">
                                                        Reference on the
                                                        statement
                                                    </Label>
                                                    <Input
                                                        id="reference"
                                                        name="reference"
                                                        required
                                                        maxLength={128}
                                                    />
                                                    <InputError
                                                        message={
                                                            errors.reference
                                                        }
                                                    />
                                                </div>
                                                <div className="grid gap-2">
                                                    <Label htmlFor="notes">
                                                        Note (staff only,
                                                        optional)
                                                    </Label>
                                                    <textarea
                                                        id="notes"
                                                        name="notes"
                                                        maxLength={1000}
                                                        className={
                                                            textareaClass
                                                        }
                                                    />
                                                </div>
                                            </>
                                        )}
                                    </ConfirmAction>
                                )}
                            </CardContent>
                        </Card>

                        {order.status === 'paid' && order.physical && (
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Fulfilment
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <Form
                                        action={`/admin/orders/${order.number}/fulfilment`}
                                        method="patch"
                                        options={{ preserveScroll: true }}
                                        className="grid gap-3 sm:grid-cols-[12rem_1fr_auto] sm:items-end"
                                    >
                                        {({ errors, processing }) => (
                                            <>
                                                <div className="grid gap-2">
                                                    <Label htmlFor="status">
                                                        Status
                                                    </Label>
                                                    <select
                                                        id="status"
                                                        name="status"
                                                        defaultValue={
                                                            order.fulfilment ===
                                                            'unfulfilled'
                                                                ? 'ready'
                                                                : order.fulfilment
                                                        }
                                                        className={selectClass}
                                                    >
                                                        {fulfilmentStatuses.map(
                                                            (o) => (
                                                                <option
                                                                    key={
                                                                        o.value
                                                                    }
                                                                    value={
                                                                        o.value
                                                                    }
                                                                >
                                                                    {o.label}
                                                                </option>
                                                            ),
                                                        )}
                                                    </select>
                                                </div>
                                                <div className="grid gap-2">
                                                    <Label htmlFor="note">
                                                        Tracking number or
                                                        collection details
                                                    </Label>
                                                    <Input
                                                        id="note"
                                                        name="note"
                                                        defaultValue={
                                                            order.fulfilmentNote ??
                                                            ''
                                                        }
                                                        maxLength={500}
                                                    />
                                                </div>
                                                <Button disabled={processing}>
                                                    Update
                                                </Button>
                                                <InputError
                                                    message={
                                                        errors.order ??
                                                        errors.status
                                                    }
                                                    className="sm:col-span-3"
                                                />
                                                <p className="text-xs text-muted-foreground sm:col-span-3">
                                                    The customer is emailed when
                                                    you mark it Ready (to
                                                    collect) or Dispatched.
                                                </p>
                                            </>
                                        )}
                                    </Form>
                                </CardContent>
                            </Card>
                        )}

                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">
                                    Items
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <table className="w-full text-sm">
                                    <tbody>
                                        {order.items.map((item) => (
                                            <tr
                                                key={item.id}
                                                className="border-b last:border-0"
                                            >
                                                <td className="py-2">
                                                    {item.title}
                                                    {item.digital && (
                                                        <span className="ml-2 text-xs text-muted-foreground">
                                                            digital
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="py-2 text-right text-muted-foreground tabular-nums">
                                                    {item.quantity} ×{' '}
                                                    {m(item.unit)}
                                                </td>
                                                <td className="py-2 text-right tabular-nums">
                                                    {m(item.total)}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                    <tfoot className="text-right tabular-nums">
                                        {order.discount > 0 && (
                                            <tr>
                                                <td
                                                    colSpan={2}
                                                    className="pt-2 text-muted-foreground"
                                                >
                                                    Discount{' '}
                                                    {order.discountCode}
                                                </td>
                                                <td className="pt-2">
                                                    −{m(order.discount)}
                                                </td>
                                            </tr>
                                        )}
                                        {order.physical && (
                                            <tr>
                                                <td
                                                    colSpan={2}
                                                    className="text-muted-foreground"
                                                >
                                                    Delivery
                                                </td>
                                                <td>{m(order.shipping)}</td>
                                            </tr>
                                        )}
                                        <tr className="font-semibold">
                                            <td colSpan={2} className="pt-2">
                                                Total
                                            </td>
                                            <td className="pt-2">
                                                {m(order.total)}
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">
                                    Emails
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2 text-sm">
                                {order.emails.length === 0 && (
                                    <p className="text-muted-foreground">
                                        No emails yet.
                                    </p>
                                )}
                                {order.emails.map((email) => (
                                    <div
                                        key={email.id}
                                        className="flex flex-wrap items-center justify-between gap-2"
                                    >
                                        <div>
                                            <div>{email.subject}</div>
                                            <div className="text-xs text-muted-foreground">
                                                to {email.recipient} ·{' '}
                                                {date(email.at)}
                                            </div>
                                            {email.error && (
                                                <div className="text-xs text-red-600 dark:text-red-400">
                                                    {email.error}
                                                </div>
                                            )}
                                        </div>
                                        <StatusBadge
                                            status={email.status}
                                            label={email.status}
                                        />
                                    </div>
                                ))}
                            </CardContent>
                        </Card>
                    </div>

                    <div className="space-y-4">
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">
                                    Customer
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-1 text-sm">
                                <div className="font-medium">
                                    {order.customer.name}
                                </div>
                                <a
                                    href={`mailto:${order.customer.email}`}
                                    className="block hover:underline"
                                >
                                    {order.customer.email}
                                </a>
                                {order.customer.phone && (
                                    <a
                                        href={`tel:${order.customer.phone}`}
                                        className="block hover:underline"
                                    >
                                        {order.customer.phone}
                                    </a>
                                )}
                            </CardContent>
                        </Card>
                        {order.shippingTo && (
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Delivery
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-1 text-sm">
                                    <div className="font-medium">
                                        {order.shippingTo.method}
                                    </div>
                                    <div>{order.shippingTo.name}</div>
                                    {order.shippingTo.phone && (
                                        <div>{order.shippingTo.phone}</div>
                                    )}
                                    {order.shippingTo.address && (
                                        <div className="whitespace-pre-line text-muted-foreground">
                                            {order.shippingTo.address}
                                        </div>
                                    )}
                                </CardContent>
                            </Card>
                        )}
                        {order.notes && (
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Customer’s note
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="text-sm whitespace-pre-line">
                                    {order.notes}
                                </CardContent>
                            </Card>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}

OrderShow.layout = {
    breadcrumbs: [{ title: 'Orders', href: '/admin/orders' }],
};
