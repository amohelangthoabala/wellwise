import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { Column } from '@/components/admin/data-table';
import { DataTable } from '@/components/admin/data-table';
import { StatusBadge } from '@/components/admin/status-badge';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { dayRange } from '@/lib/admin';
import type { Option, Paginated, TableQuery } from '@/types/admin';

type CodeRow = {
    id: number;
    code: string;
    percent: number;
    starts_on: string | null;
    ends_on: string | null;
    max_uses: number | null;
    used: number;
    paid: number;
    state: string;
    stateLabel: string;
};

const columns: Column<CodeRow>[] = [
    {
        key: 'code',
        label: 'Code',
        sortable: true,
        render: (c) => <span className="font-mono">{c.code}</span>,
    },
    {
        key: 'percent',
        label: 'Discount',
        sortable: true,
        align: 'right',
        render: (c) => `${c.percent}% off`,
    },
    {
        key: 'expires_at',
        label: 'When',
        sortable: true,
        render: (c) => (
            <span className="text-muted-foreground">
                {dayRange(c.starts_on, c.ends_on)}
            </span>
        ),
    },
    {
        key: 'used_count',
        label: 'Used',
        sortable: true,
        align: 'right',
        render: (c) => (
            <span>
                {c.used}
                {c.max_uses !== null && ` of ${c.max_uses}`}
                <span className="block text-xs font-normal text-muted-foreground">
                    {c.paid} paid
                </span>
            </span>
        ),
    },
    {
        key: 'state',
        label: 'Status',
        render: (c) => <StatusBadge status={c.state} label={c.stateLabel} />,
    },
];

export default function DiscountsIndex({
    codes,
    query,
    states,
}: {
    codes: Paginated<CodeRow>;
    query: TableQuery;
    states: Option[];
}) {
    return (
        <>
            <Head title="Discount codes" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <Heading
                        title="Discount codes"
                        description="Codes customers type at checkout for a percentage off their books."
                    />
                    <Button asChild>
                        <Link href="/admin/discounts/create">
                            <Plus /> New code
                        </Link>
                    </Button>
                </div>
                <DataTable
                    rows={codes}
                    columns={columns}
                    query={query}
                    filters={[
                        { name: 'state', label: 'Status', options: states },
                    ]}
                    rowKey={(c) => c.id}
                    rowHref={(c) => `/admin/discounts/${c.id}/edit`}
                    searchPlaceholder="Code"
                    empty="No discount codes yet."
                />
            </div>
        </>
    );
}

DiscountsIndex.layout = {
    breadcrumbs: [{ title: 'Discount codes', href: '/admin/discounts' }],
};
