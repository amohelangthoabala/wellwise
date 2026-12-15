import { Head, Link, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    CalendarDays,
    Clock,
    Inbox,
    PackageCheck,
    ReceiptText,
    UserCheck,
} from 'lucide-react';
import type { ReactNode } from 'react';
import Heading from '@/components/heading';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { money } from '@/lib/admin';
import { dashboard } from '@/routes';

type OrdersSummary = {
    toVerify: number;
    awaiting: number;
    toFulfil: number;
    paidThisMonth: { currency: string; orders: number; total: number }[];
    lowStock: { title: string; stock: number }[];
    failedEmails: number;
};

function Tile({
    href,
    label,
    value,
    hint,
    icon,
}: {
    href: string;
    label: string;
    value: number;
    hint: string;
    icon: ReactNode;
}) {
    return (
        <Link
            href={href}
            className="block rounded-xl transition hover:ring-2 hover:ring-ring/30"
        >
            <Card className="h-full gap-2">
                <CardHeader className="flex flex-row items-center justify-between">
                    <CardTitle className="text-sm font-medium text-muted-foreground">
                        {label}
                    </CardTitle>
                    {icon}
                </CardHeader>
                <CardContent>
                    <div className="text-3xl font-semibold tabular-nums">
                        {value}
                    </div>
                    <p className="text-xs text-muted-foreground">{hint}</p>
                </CardContent>
            </Card>
        </Link>
    );
}

type InboxSummary = { new: number; mine: number; applications: number | null };

export default function Dashboard({
    orders,
    inbox,
}: {
    orders: OrdersSummary | null;
    inbox: InboxSummary;
}) {
    const { can } = usePage().props.auth;

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Today"
                    description="What needs your attention."
                />

                <div className="grid gap-4 md:grid-cols-3">
                    <Tile
                        href="/admin/enquiries"
                        label="New enquiries"
                        value={inbox.new}
                        hint="Contact, bulk order and partnership forms"
                        icon={
                            <Inbox className="size-4 text-muted-foreground" />
                        }
                    />
                    <Tile
                        href="/admin/enquiries?view=mine"
                        label="Assigned to you"
                        value={inbox.mine}
                        hint="Open enquiries you are handling"
                        icon={
                            <UserCheck className="size-4 text-muted-foreground" />
                        }
                    />
                    {inbox.applications !== null && (
                        <Tile
                            href="/admin/events"
                            label="Event applications"
                            value={inbox.applications}
                            hint="Waiting for a decision"
                            icon={
                                <CalendarDays className="size-4 text-muted-foreground" />
                            }
                        />
                    )}
                </div>

                {orders && (
                    <>
                        <div className="grid gap-4 md:grid-cols-3">
                            <Tile
                                href="/admin/orders?view=to_verify"
                                label="Payments to verify"
                                value={orders.toVerify}
                                hint="Customers have sent a payment reference"
                                icon={
                                    <ReceiptText className="size-4 text-muted-foreground" />
                                }
                            />
                            <Tile
                                href="/admin/orders?view=to_fulfil"
                                label="Orders to fulfil"
                                value={orders.toFulfil}
                                hint="Paid, not yet collected or delivered"
                                icon={
                                    <PackageCheck className="size-4 text-muted-foreground" />
                                }
                            />
                            <Tile
                                href="/admin/orders?view=awaiting"
                                label="Awaiting payment"
                                value={orders.awaiting}
                                hint="Stock is held until the hold runs out"
                                icon={
                                    <Clock className="size-4 text-muted-foreground" />
                                }
                            />
                        </div>

                        <div className="grid gap-4 md:grid-cols-2">
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Paid this month
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-1 text-sm">
                                    {orders.paidThisMonth.length === 0 && (
                                        <p className="text-muted-foreground">
                                            No paid orders yet this month.
                                        </p>
                                    )}
                                    {orders.paidThisMonth.map((row) => (
                                        <p key={row.currency}>
                                            <span className="text-lg font-semibold tabular-nums">
                                                {money(row.currency, row.total)}
                                            </span>{' '}
                                            <span className="text-muted-foreground">
                                                from {row.orders} order
                                                {row.orders === 1 ? '' : 's'}
                                            </span>
                                        </p>
                                    ))}
                                </CardContent>
                            </Card>
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Stock and email
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-2 text-sm">
                                    {orders.lowStock.length === 0 ? (
                                        <p className="text-muted-foreground">
                                            Stock levels are fine.
                                        </p>
                                    ) : (
                                        orders.lowStock.map((p) => (
                                            <p
                                                key={p.title}
                                                className="flex items-center gap-2"
                                            >
                                                <AlertTriangle className="size-4 text-amber-600" />
                                                {p.title}: {p.stock} left
                                            </p>
                                        ))
                                    )}
                                    {orders.failedEmails > 0 && (
                                        <p className="flex items-center gap-2 text-red-600 dark:text-red-400">
                                            <AlertTriangle className="size-4" />
                                            {orders.failedEmails} email
                                            {orders.failedEmails === 1
                                                ? ''
                                                : 's'}{' '}
                                            failed to send.{' '}
                                            {can?.settings ? (
                                                <Link
                                                    href="/admin/emails?status=failed"
                                                    className="underline underline-offset-2"
                                                >
                                                    Show them
                                                </Link>
                                            ) : (
                                                'Check the order pages.'
                                            )}
                                        </p>
                                    )}
                                </CardContent>
                            </Card>
                        </div>
                    </>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};
