import { Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Inside } from '@/site/components';
import { useMoney } from '@/site/lib';
import type { CartLine, Product } from '@/site/types';

/** Keeps what the shopper types, and saves it to the bag after a short pause. */
function Quantity({
    product,
    quantity,
}: {
    product: Product;
    quantity: number;
}) {
    const [value, setValue] = useState(String(quantity));

    useEffect(() => setValue(String(quantity)), [quantity]);

    useEffect(() => {
        const next = Math.floor(Number(value));

        if (!Number.isFinite(next) || next < 1 || next === quantity) {
            return;
        }

        const timer = setTimeout(
            () =>
                router.patch(
                    `/cart/${product.slug}`,
                    { quantity: next },
                    { preserveScroll: true },
                ),
            400,
        );

        return () => clearTimeout(timer);
    }, [value, quantity, product.slug]);

    return (
        <input
            aria-label={`Quantity ${product.format}`}
            className="qty"
            type="number"
            min={1}
            max={product.digital ? 1 : (product.stock ?? 1)}
            value={value}
            onChange={(e) => setValue(e.target.value)}
        />
    );
}

export default function Cart({ lines }: { lines: CartLine[] }) {
    const money = useMoney();
    const subtotal = lines.reduce(
        (sum, l) => sum + l.product.price * l.quantity,
        0,
    );
    const physical = lines.some((l) => !l.product.digital);
    const options = { preserveScroll: true };

    return (
        <Inside page="cart">
            {lines.map(({ product, quantity }) => (
                <div className="cartline" key={product.slug}>
                    <Link href={`/shop/${product.slug}`}>
                        {product.title} · {product.format}
                    </Link>
                    <Quantity product={product} quantity={quantity} />
                    {money(product.price * quantity)}
                    <button
                        type="button"
                        className="link"
                        onClick={() =>
                            router.delete(`/cart/${product.slug}`, options)
                        }
                    >
                        Remove
                    </button>
                </div>
            ))}
            {lines.length ? (
                <>
                    <h3>Subtotal {money(subtotal)}</h3>
                    <p>
                        {physical
                            ? 'Delivery calculated at checkout.'
                            : 'Digital only. No delivery fee.'}
                    </p>
                    <Link className="btn" href="/checkout">
                        Checkout
                    </Link>
                </>
            ) : (
                <p>Your bag is empty.</p>
            )}{' '}
            <Link href="/shop">Continue shopping</Link>
        </Inside>
    );
}
