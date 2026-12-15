import { Head, router } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { money } from '@/lib/admin';

type OrderTotals = {
    currency: string;
    orders: number;
    subtotal: number;
    discount: number;
    shipping: number;
    total: number;
};
type ProductRow = {
    title: string;
    digital: boolean;
    currency: string;
    units: number;
    revenue: number;
};
type CollectedRow = {
    kind: string;
    channel: string;
    method: string;
    currency: string;
    payments: number;
    amount: number;
};
type RefundRow = { currency: string; refunds: number; amount: number };

const ymd = (d: Date) =>
    `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

/** Quick ranges, in the browser's own calendar (Maseru for WellWise staff). */
const presets = () => {
    const now = new Date();
    const y = now.getFullYear();
    const m = now.getMonth();

    return [
        { label: 'This month', from: ymd(new Date(y, m, 1)), to: ymd(now) },
        {
            label: 'Last month',
            from: ymd(new Date(y, m - 1, 1)),
            to: ymd(new Date(y, m, 0)),
        },
        { label: 'This year', from: ymd(new Date(y, 0, 1)), to: ymd(now) },
    ];
};

function Table({
    head,
    rows,
    empty,
}: {
    head: string[];
    rows: (string | number)[][];
    empty: string;
}) {
    if (rows.length === 0) {
        return <p className="text-sm text-muted-foreground">{empty}</p>;
    }

    return (
        <div className="overflow-x-auto">
            <table className="w-full text-sm">
                <thead>
                    <tr className="border-b text-left text-muted-foreground">
                        {head.map((h, i) => (
                            <th
                                key={h}
                                className={`py-2 pr-4 font-medium ${i > 0 ? 'text-right' : ''}`}
                            >
                                {h}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row, r) => (
                        <tr key={r} className="border-b last:border-0">
                            {row.map((cell, i) => (
                                <td
                                    key={i}
                                    className={`py-2 pr-4 ${i > 0 ? 'text-right tabular-nums' : ''}`}
                                >
                                    {cell}
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

export default function SalesReport({
    range,
    orders,
    products,
    collected,
    refunds,
}: {
    range: { from: string; to: string };
    orders: OrderTotals[];
    products: ProductRow[];
    collected: CollectedRow[];
    refunds: RefundRow[];
}) {
    const [from, setFrom] = useState(range.from);
    const [to, setTo] = useState(range.to);
    const go = (next: { from: string; to: string }) =>
        router.get('/admin/reports/sales', next, { preserveScroll: true });
    const totals = collected.reduce<Record<string, number>>((sum, row) => {
        sum[row.currency] = (sum[row.currency] ?? 0) + row.amount;

        return sum;
    }, {});
    const refunded = Object.fromEntries(
        refunds.map((r) => [r.currency, r.amount]),
    );

    return (
        <>
            <Head title="Sales report" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <Heading
                        title="Sales report"
                        description="Money from book sales and event fees, from the site’s own records. Compare it with your MoPay statements and bank account."
                    />
                    <Button variant="outline" asChild>
                        <a
                            href={`/admin/reports/sales.csv?from=${range.from}&to=${range.to}`}
                        >
                            <Download />
                            Download payments (CSV)
                        </a>
                    </Button>
                </div>

                <form
                    className="flex flex-wrap items-end gap-3"
                    onSubmit={(e) => {
                        e.preventDefault();
                        go({ from, to });
                    }}
                >
                    <div className="grid gap-1">
                        <Label htmlFor="from">From</Label>
                        <Input
                            id="from"
                            type="date"
                            value={from}
                            onChange={(e) => setFrom(e.target.value)}
                        />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="to">To</Label>
                        <Input
                            id="to"
                            type="date"
                            value={to}
                            onChange={(e) => setTo(e.target.value)}
                        />
                    </div>
                    <Button type="submit" variant="secondary">
                        Show
                    </Button>
                    <div className="flex flex-wrap gap-1">
                        {presets().map((p) => (
                            <Button
                                key={p.label}
                                type="button"
                                size="sm"
                                variant={
                                    p.from === range.from && p.to === range.to
                                        ? 'secondary'
                                        : 'ghost'
                                }
                                onClick={() => {
                                    setFrom(p.from);
                                    setTo(p.to);
                                    go(p);
                                }}
                            >
                                {p.label}
                            </Button>
                        ))}
                    </div>
                </form>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {Object.keys(totals).length === 0 ? (
                        <Card className="sm:col-span-2 lg:col-span-3">
                            <CardContent className="text-sm text-muted-foreground">
                                No confirmed payments in these dates.
                            </CardContent>
                        </Card>
                    ) : (
                        Object.entries(totals).map(([currency, amount]) => (
                            <Card key={currency} className="gap-1">
                                <CardHeader>
                                    <CardTitle className="text-sm font-normal text-muted-foreground">
                                        Received in {currency}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <p className="text-2xl font-semibold tabular-nums">
                                        {money(currency, amount)}
                                    </p>
                                    {refunded[currency] ? (
                                        <p className="text-sm text-muted-foreground">
                                            {money(
                                                currency,
                                                refunded[currency],
                                            )}{' '}
                                            refunded
                                        </p>
                                    ) : null}
                                </CardContent>
                            </Card>
                        ))
                    )}
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>How it was paid</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Table
                            head={['', 'Payments', 'Amount']}
                            rows={collected.map((c) => [
                                `${c.kind} · ${c.channel} · ${c.method}`,
                                c.payments,
                                money(c.currency, c.amount),
                            ])}
                            empty="Nothing received in these dates."
                        />
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Book orders</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Table
                            head={[
                                'Currency',
                                'Orders',
                                'Books',
                                'Discounts',
                                'Delivery',
                                'Total',
                            ]}
                            rows={orders.map((o) => [
                                o.currency,
                                o.orders,
                                money(o.currency, o.subtotal),
                                o.discount
                                    ? `−${money(o.currency, o.discount)}`
                                    : '—',
                                money(o.currency, o.shipping),
                                money(o.currency, o.total),
                            ])}
                            empty="No orders paid in these dates."
                        />
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>By book</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Table
                            head={['Book', 'Copies', 'Sales']}
                            rows={products.map((p) => [
                                `${p.title}${p.digital ? ' (e-book)' : ''}`,
                                p.units,
                                money(p.currency, p.revenue),
                            ])}
                            empty="No books sold in these dates."
                        />
                        <p className="mt-3 text-xs text-muted-foreground">
                            Sales are before discounts and delivery, by the date
                            each order was paid.
                        </p>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

SalesReport.layout = {
    breadcrumbs: [{ title: 'Sales report', href: '/admin/reports/sales' }],
};
