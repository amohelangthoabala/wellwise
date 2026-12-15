import { Form, Link, usePoll } from '@inertiajs/react';
import { useEffect } from 'react';
import { Field, FieldError, Inside } from '@/site/components';
import { dateTime } from '@/site/lib';

type Order = {
    number: string;
    status:
        | 'awaiting_payment'
        | 'payment_submitted'
        | 'paid'
        | 'expired'
        | 'cancelled'
        | 'refunded';
    statusLabel: string;
    currency: string;
    items: { title: string; quantity: number; total: number }[];
    subtotal: number;
    discount: number;
    shipping: number;
    total: number;
    delivery: string | null;
    deliveryInstructions: string | null;
    digital: boolean;
    fulfilment: string;
    fulfilmentNote: string | null;
    reservedUntil: string | null;
};

/** The customer's order page: what they ordered, its status and how to pay. */
export default function OrderPage({
    order,
    paymentMethods,
    paymentUrl,
    payOnlineUrl,
    onlinePending,
}: {
    order: Order;
    paymentMethods: Record<string, { label: string; instructions: string }>;
    paymentUrl: string | null;
    payOnlineUrl: string | null;
    onlinePending: boolean;
}) {
    // While MoPay is still confirming a payment, check again every few seconds.
    const { start, stop } = usePoll(4000, {}, { autoStart: false });

    useEffect(() => {
        if (onlinePending) {
            start();
        } else {
            stop();
        }

        return stop;
    }, [onlinePending, start, stop]);

    const money = (value: number) => `${order.currency} ${value.toFixed(2)}`;

    return (
        <Inside page="checkout" title={`Order ${order.number}`}>
            <p>
                <strong>{order.statusLabel}</strong>
            </p>
            {order.items.map((item) => (
                <p key={item.title}>
                    {item.quantity} × {item.title} · {money(item.total)}
                </p>
            ))}
            {order.discount > 0 && <p>Discount · −{money(order.discount)}</p>}
            {!order.digital && (
                <p>
                    {order.delivery} · {money(order.shipping)}
                </p>
            )}
            <h3>Total {money(order.total)}</h3>

            {order.status === 'awaiting_payment' && onlinePending && (
                <p role="status">
                    We are waiting for MoPay to confirm your payment. Approve it
                    on your phone if asked; this page updates by itself.
                </p>
            )}
            {order.status === 'awaiting_payment' && payOnlineUrl && (
                <Form action={payOnlineUrl} method="post">
                    {({ errors, processing }) => (
                        <>
                            <h2>Pay online</h2>
                            <p>
                                M-Pesa, EcoCash or card, on MoPay’s secure page.
                                Your order is confirmed as soon as it goes
                                through.
                            </p>
                            <button disabled={processing}>
                                Pay {money(order.total)} now
                            </button>
                            <FieldError message={errors.payment} />
                        </>
                    )}
                </Form>
            )}
            {order.status === 'awaiting_payment' && (
                <>
                    {payOnlineUrl && Object.keys(paymentMethods).length > 0 && (
                        <h2>Or pay another way</h2>
                    )}
                    {order.reservedUntil && (
                        <p>
                            We are holding your items until{' '}
                            {dateTime(order.reservedUntil)}. Please pay before
                            then, using your order number{' '}
                            <strong>{order.number}</strong> as the reference.
                        </p>
                    )}
                    {Object.entries(paymentMethods).map(([value, m]) => (
                        <div key={value}>
                            <h3>{m.label}</h3>
                            <p className="instructions">{m.instructions}</p>
                        </div>
                    ))}
                    {paymentUrl && Object.keys(paymentMethods).length > 0 && (
                        <Form action={paymentUrl} method="post">
                            {({ errors, processing }) => (
                                <>
                                    <h2>Send your payment details</h2>
                                    <label>
                                        Payment method
                                        <select required name="method">
                                            <option value="">
                                                Select payment
                                            </option>
                                            {Object.entries(paymentMethods).map(
                                                ([value, m]) => (
                                                    <option
                                                        key={value}
                                                        value={value}
                                                    >
                                                        {m.label}
                                                    </option>
                                                ),
                                            )}
                                        </select>
                                        <FieldError message={errors.method} />
                                    </label>
                                    <Field
                                        name="reference"
                                        error={errors.reference}
                                    />
                                    <Field name="proof" error={errors.proof} />
                                    <button disabled={processing}>
                                        Submit for verification
                                    </button>
                                </>
                            )}
                        </Form>
                    )}
                </>
            )}
            {order.status === 'payment_submitted' && (
                <p>
                    Thank you. We are checking your payment and will email you
                    once it is confirmed.
                </p>
            )}
            {order.status === 'paid' && (
                <p>
                    Payment confirmed.{' '}
                    {order.digital
                        ? 'Your download link has been emailed to you.'
                        : `${order.delivery} · ${order.fulfilment}. ${order.fulfilmentNote ?? order.deliveryInstructions ?? 'We will let you know when your order is on its way.'}`}
                </p>
            )}
            {order.status === 'cancelled' && (
                <p>
                    This order was cancelled. If you have already paid, contact
                    us with your order number.{' '}
                    <Link href="/shop">Shop again</Link>
                </p>
            )}
            {order.status === 'expired' && (
                <p>
                    This order expired before payment arrived, so the items were
                    released. If you have already paid, contact us with your
                    order number. <Link href="/shop">Shop again</Link>
                </p>
            )}
            <p>
                Keep this page’s link: it is also in your email. Questions?{' '}
                <Link href="/contact">Contact us</Link>.
            </p>
        </Inside>
    );
}
