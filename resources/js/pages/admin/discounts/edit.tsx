import { Head, Link } from '@inertiajs/react';
import { ConfirmAction } from '@/components/admin/confirm-action';
import type { DiscountValues } from '@/components/admin/discount-form';
import { DiscountForm } from '@/components/admin/discount-form';
import { StatusBadge } from '@/components/admin/status-badge';
import Heading from '@/components/heading';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { date, money } from '@/lib/admin';

type Code = DiscountValues & {
    id: number;
    code: string;
    percent: number;
    used: number;
    state: string;
    stateLabel: string;
    locked: boolean;
};

type OrderRow = {
    id: number;
    number: string;
    customer: string;
    status: string;
    statusLabel: string;
    currency: string;
    discount: number;
    at: string | null;
};

type Given = { currency: string; amount: number; orders: number };

const explain: Record<string, string> = {
    live: 'Customers can use this code now.',
    scheduled: 'Customers can use this code from its first day.',
    ended: 'Its last day has passed, so checkout refuses it.',
    used_up:
        'It has reached its use limit, so checkout refuses it. Raise the limit to allow more.',
    off: 'It is switched off, so checkout refuses it.',
};

export default function DiscountEdit({
    code,
    orders,
    ordersTotal,
    given,
}: {
    code: Code;
    orders: OrderRow[];
    ordersTotal: number;
    given: Given[];
}) {
    return (
        <>
            <Head title={code.code} />
            <div className="flex max-w-3xl flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-center gap-3">
                    <Heading
                        title={code.code}
                        description={`${code.percent}% off the books in an order.`}
                    />
                    <StatusBadge status={code.state} label={code.stateLabel} />
                </div>
                <p className="-mt-4 text-sm text-muted-foreground">
                    {explain[code.state]}
                </p>

                <Card>
                    <CardContent>
                        {/* Keyed so saved values refill the form. */}
                        <DiscountForm
                            key={JSON.stringify(code)}
                            action={`/admin/discounts/${code.id}`}
                            values={code}
                            locked={code.locked}
                        />
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Use</CardTitle>
                        <CardDescription>
                            Used {code.used}{' '}
                            {code.used === 1 ? 'time' : 'times'}
                            {code.max_uses !== null &&
                                ` of ${code.max_uses} allowed`}
                            . Unpaid orders count while they hold their books,
                            and give the use back if they expire or are
                            cancelled.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        {given.length > 0 && (
                            <div className="flex flex-wrap gap-6">
                                {given.map((g) => (
                                    <div key={g.currency}>
                                        <div className="text-xl font-semibold">
                                            {money(g.currency, g.amount)}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            given off {g.orders} paid{' '}
                                            {g.orders === 1
                                                ? 'order'
                                                : 'orders'}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                        {orders.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No orders have used this code yet.
                            </p>
                        ) : (
                            <div className="divide-y rounded-md border">
                                {orders.map((o) => (
                                    <Link
                                        key={o.id}
                                        href={`/admin/orders/${o.number}`}
                                        className="flex flex-wrap items-center gap-x-4 gap-y-1 px-3 py-2 text-sm hover:bg-muted/50"
                                    >
                                        <span className="font-medium">
                                            {o.number}
                                        </span>
                                        <span className="flex-1 text-muted-foreground">
                                            {o.customer} · {date(o.at)}
                                        </span>
                                        <span>
                                            −{money(o.currency, o.discount)}
                                        </span>
                                        <StatusBadge
                                            status={o.status}
                                            label={o.statusLabel}
                                        />
                                    </Link>
                                ))}
                            </div>
                        )}
                        {ordersTotal > orders.length && (
                            <p className="text-xs text-muted-foreground">
                                Showing the latest {orders.length} of{' '}
                                {ordersTotal} orders.
                            </p>
                        )}
                    </CardContent>
                </Card>

                {!code.locked && (
                    <div>
                        <ConfirmAction
                            action={`/admin/discounts/${code.id}`}
                            method="delete"
                            label="Delete code"
                            variant="outline"
                            destructive
                            title={`Delete ${code.code}?`}
                            description="No order has used it, so it can be removed for good. Customers who type it will be told it is not valid."
                        />
                    </div>
                )}
            </div>
        </>
    );
}

DiscountEdit.layout = {
    breadcrumbs: [{ title: 'Discount codes', href: '/admin/discounts' }],
};
