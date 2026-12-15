import { Form, router } from '@inertiajs/react';
import { useState } from 'react';
import { Consent, Field, FieldError, Inside } from '@/site/components';
import { useMoney, useSite } from '@/site/lib';
import type { CartLine } from '@/site/types';

type DeliveryOption = {
    code: string;
    label: string;
    instructions: string | null;
    requires_address: boolean;
};

type Bill = {
    currency: string;
    symbol: string;
    delivery: string | null;
    discount: string | null;
    subtotal: number;
    discountAmount: number;
    shipping: number;
    total: number;
};

type PaymentMethods = Record<string, { label: string; instructions: string }>;

/** Same format as prices elsewhere on the site, e.g. R2 098 or M185.5. */
const amount = (symbol: string, value: number) =>
    `${symbol}${Number(value.toFixed(2)).toLocaleString('en-ZA')}`;

/**
 * Guest checkout, as in the original: choose delivery and discount, calculate the total,
 * then give contact and payment details. Placing the order holds the stock until payment.
 */
export default function Checkout({
    lines,
    delivery,
    paymentMethods,
    payOnline,
    open,
    quote,
}: {
    lines: CartLine[];
    delivery: DeliveryOption[];
    paymentMethods: PaymentMethods;
    payOnline: boolean;
    open: boolean;
    quote?: Bill | { error: string };
}) {
    const money = useMoney();
    const { market } = useSite();
    const [route, setRoute] = useState('');
    const [discount, setDiscount] = useState('');
    const [method, setMethod] = useState('');
    const [asked, setAsked] = useState<string | null>(null);
    const [calculating, setCalculating] = useState(false);
    const physical = lines.some((l) => !l.product.digital);
    const option = delivery.find((d) => d.code === route);

    // A total only counts for the delivery, discount and currency it was calculated for.
    const key = [
        route,
        discount.trim().toUpperCase(),
        market.currency.code,
    ].join('|');
    const current = asked === key ? quote : undefined;
    const bill = current && !('error' in current) ? current : null;
    const quoteError = current && 'error' in current ? current.error : null;

    const calculate = () => {
        setCalculating(true);
        router.reload({
            data: { delivery: route, discount },
            only: ['quote'],
            onSuccess: () => setAsked(key),
            onFinish: () => setCalculating(false),
        });
    };

    return (
        <Inside page="checkout">
            {lines.map(({ product, quantity }) => (
                <p key={product.slug}>
                    {quantity} × {product.title} • {product.format} ·{' '}
                    {money(product.price * quantity)}
                </p>
            ))}
            <Form
                action="/checkout"
                method="post"
                options={{ preserveScroll: true }}
            >
                {({ errors, processing }) => (
                    <>
                        <h2>Guest checkout</h2>
                        <label>
                            Country
                            <select
                                value={market.country}
                                onChange={(e) => {
                                    setRoute('');
                                    router.post(
                                        '/market',
                                        { country: e.target.value },
                                        { preserveScroll: true },
                                    );
                                }}
                            >
                                {market.countries.map((c) => (
                                    <option key={c}>{c}</option>
                                ))}
                            </select>
                        </label>
                        {physical ? (
                            <>
                                <label>
                                    Delivery or collection
                                    <select
                                        name="delivery"
                                        required
                                        value={route}
                                        onChange={(e) =>
                                            setRoute(e.target.value)
                                        }
                                    >
                                        <option value="">
                                            Select an option
                                        </option>
                                        {delivery.map((d) => (
                                            <option key={d.code} value={d.code}>
                                                {d.label}
                                            </option>
                                        ))}
                                    </select>
                                    <FieldError message={errors.delivery} />
                                </label>
                                <p>
                                    {option?.instructions ??
                                        (!delivery.length
                                            ? 'Delivery rates awaiting confirmation.'
                                            : '')}
                                </p>
                            </>
                        ) : (
                            <p>Digital delivery • No shipping fee</p>
                        )}
                        <label>
                            Discount code (optional)
                            <input
                                name="discount"
                                value={discount}
                                onChange={(e) => setDiscount(e.target.value)}
                            />
                            <FieldError message={errors.discount} />
                        </label>
                        {!bill ? (
                            <button
                                type="button"
                                onClick={calculate}
                                disabled={
                                    !open ||
                                    !lines.length ||
                                    calculating ||
                                    (physical && !route)
                                }
                            >
                                Calculate total
                            </button>
                        ) : (
                            <>
                                <h3>
                                    Total {amount(bill.symbol, bill.total)}{' '}
                                    including delivery of{' '}
                                    {amount(bill.symbol, bill.shipping)}
                                    {bill.discountAmount > 0 &&
                                        ` and a discount of ${amount(bill.symbol, bill.discountAmount)}`}
                                </h3>
                                <input
                                    type="hidden"
                                    name="total"
                                    value={bill.total}
                                />
                                <Field name="name" error={errors.name} />
                                <Field name="email" error={errors.email} />
                                <Field name="phone" error={errors.phone} />
                                {physical && option?.requires_address && (
                                    <>
                                        <Field
                                            name="ship_address"
                                            error={errors.ship_address}
                                        />
                                        <Field
                                            name="ship_city"
                                            error={errors.ship_city}
                                        />
                                        <Field
                                            name="ship_postal_code"
                                            error={errors.ship_postal_code}
                                        />
                                    </>
                                )}
                                <Field name="notes" error={errors.notes} />
                                <label>
                                    Payment method
                                    <select
                                        required
                                        name="method"
                                        value={method}
                                        onChange={(e) =>
                                            setMethod(e.target.value)
                                        }
                                    >
                                        <option value="">Select payment</option>
                                        {payOnline && (
                                            <option value="mopay">
                                                Pay online now: M-Pesa, EcoCash
                                                or card
                                            </option>
                                        )}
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
                                {method === 'mopay' ? (
                                    <p className="instructions">
                                        After you place the order you go to
                                        MoPay’s secure page to pay, then come
                                        back here. Your order is confirmed as
                                        soon as the payment goes through.
                                    </p>
                                ) : (
                                    <>
                                        {method && (
                                            <p className="instructions">
                                                {
                                                    paymentMethods[method]
                                                        ?.instructions
                                                }
                                            </p>
                                        )}
                                        <p>
                                            Already paid? Add your reference
                                            below. If not, place the order
                                            first: we hold your items while you
                                            pay, and you can send the reference
                                            from your order page.
                                        </p>
                                        <Field
                                            name="reference"
                                            required={false}
                                            error={errors.reference}
                                        />
                                        <Field
                                            name="proof"
                                            error={errors.proof}
                                        />
                                    </>
                                )}
                                <Consent error={errors.consent} />
                                <button disabled={!open || processing}>
                                    {method === 'mopay'
                                        ? 'Place order and pay'
                                        : 'Place order'}
                                </button>
                            </>
                        )}
                        {!open && (
                            <p>
                                Orders are not open yet. Please check
                                availability before making payment.
                            </p>
                        )}
                        {[quoteError, errors.cart, errors.total]
                            .filter(Boolean)
                            .map((message) => (
                                <p
                                    key={message}
                                    className="field-error"
                                    role="alert"
                                >
                                    {message}
                                </p>
                            ))}
                    </>
                )}
            </Form>
        </Inside>
    );
}
