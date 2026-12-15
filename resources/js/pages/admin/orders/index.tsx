import { Head } from '@inertiajs/react';
import type { Column } from '@/components/admin/data-table';
import { DataTable } from '@/components/admin/data-table';
import { ViewTabs } from '@/components/admin/view-tabs';
import { StatusBadge } from '@/components/admin/status-badge';
import Heading from '@/components/heading';
import { date, money } from '@/lib/admin';
import type { Option, Paginated, TableQuery } from '@/types/admin';

type OrderRow = {
    number: string;
    customer: string;
    email: string;
    placed: string;
    total: number;
    currency: string;
    items: number;
    status: string;
    statusLabel: string;
    fulfilment: string;
    fulfilmentLabel: string;
};

const columns: Column<OrderRow>[] = [
    { key: 'number', label: 'Order', sortable: true, render: (o) => o.number },
    {
        key: 'customer',
        label: 'Customer',
        render: (o) => (
            <div>
                <div>{o.customer}</div>
                <div className="text-xs text-muted-foreground">{o.email}</div>
            </div>
        ),
    },
    {
        key: 'created_at',
        label: 'Placed',
        sortable: true,
        render: (o) => date(o.placed),
    },
    {
        key: 'status',
        label: 'Status',
        render: (o) => (
            <div className="flex flex-wrap gap-1">
                <StatusBadge status={o.status} label={o.statusLabel} />
                {o.status === 'paid' && (
                    <StatusBadge
                        status={o.fulfilment}
                        label={o.fulfilmentLabel}
                    />
                )}
            </div>
        ),
    },
    {
        key: 'total',
        label: 'Total',
        sortable: true,
        align: 'right',
        render: (o) => money(o.currency, o.total),
    },
];

export default function OrdersIndex({
    orders,
    query,
    views,
    statuses,
}: {
    orders: Paginated<OrderRow>;
    query: TableQuery & { view: string };
    views: (Option & { count: number | null })[];
    statuses: Option[];
}) {
    return (
        <>
            <Head title="Orders" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Orders"
                    description="Check payments, then send or hand over the books."
                />
                <ViewTabs
                    label="Order views"
                    views={views}
                    current={query.view}
                    href={(view) => `/admin/orders?view=${view}`}
                />
                <DataTable
                    rows={orders}
                    columns={columns}
                    query={query}
                    filters={
                        query.view === 'all'
                            ? [
                                  {
                                      name: 'status',
                                      label: 'Status',
                                      options: statuses,
                                  },
                              ]
                            : []
                    }
                    rowKey={(o) => o.number}
                    rowHref={(o) => `/admin/orders/${o.number}`}
                    searchPlaceholder="Order number, name or email"
                    empty={
                        query.view === 'to_verify'
                            ? 'No payments waiting to be checked.'
                            : 'No orders found.'
                    }
                />
            </div>
        </>
    );
}

OrdersIndex.layout = {
    breadcrumbs: [{ title: 'Orders', href: '/admin/orders' }],
};
