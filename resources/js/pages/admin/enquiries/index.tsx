import { Head } from '@inertiajs/react';
import type { Column } from '@/components/admin/data-table';
import { DataTable } from '@/components/admin/data-table';
import { StatusBadge } from '@/components/admin/status-badge';
import { ViewTabs } from '@/components/admin/view-tabs';
import Heading from '@/components/heading';
import { date } from '@/lib/admin';
import type { Option, Paginated, TableQuery } from '@/types/admin';

type EnquiryRow = {
    id: number;
    from: string;
    email: string;
    organisation: string | null;
    type: string;
    typeLabel: string;
    status: string;
    statusLabel: string;
    preview: string;
    assignee: string | null;
    received: string | null;
};

const columns: Column<EnquiryRow>[] = [
    {
        key: 'from',
        label: 'From',
        render: (e) => (
            <span className="flex items-start gap-2">
                {e.status === 'new' && (
                    <span
                        className="mt-1.5 size-2 shrink-0 rounded-full bg-sky-500"
                        aria-label="New"
                    />
                )}
                <span>
                    <span
                        className={
                            e.status === 'new' ? 'block font-semibold' : 'block'
                        }
                    >
                        {e.organisation ? `${e.organisation} · ` : ''}
                        {e.from}
                    </span>
                    <span className="block text-xs font-normal text-muted-foreground">
                        {e.preview || e.email}
                    </span>
                </span>
            </span>
        ),
    },
    { key: 'type', label: 'Type', render: (e) => e.typeLabel },
    {
        key: 'assignee',
        label: 'Assigned to',
        render: (e) =>
            e.assignee ?? <span className="text-muted-foreground">Nobody</span>,
    },
    {
        key: 'created_at',
        label: 'Received',
        sortable: true,
        render: (e) => (e.received ? date(e.received) : ''),
    },
    {
        key: 'status',
        label: 'Status',
        render: (e) => <StatusBadge status={e.status} label={e.statusLabel} />,
    },
];

export default function EnquiriesIndex({
    enquiries,
    query,
    views,
    types,
}: {
    enquiries: Paginated<EnquiryRow>;
    query: TableQuery & { view: string };
    views: (Option & { count: number | null })[];
    types: Option[];
}) {
    return (
        <>
            <Head title="Enquiries" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Enquiries"
                    description="Messages from the contact, bulk order, partnership and volunteer forms."
                />
                <ViewTabs
                    label="Enquiry views"
                    views={views}
                    current={query.view}
                    href={(view) => `/admin/enquiries?view=${view}`}
                />
                <DataTable
                    rows={enquiries}
                    columns={columns}
                    query={query}
                    filters={[{ name: 'type', label: 'Type', options: types }]}
                    rowKey={(e) => e.id}
                    rowHref={(e) => `/admin/enquiries/${e.id}`}
                    searchPlaceholder="Name, email, organisation or message"
                    empty={
                        query.view === 'open'
                            ? 'Nothing waiting. All caught up.'
                            : 'No enquiries here.'
                    }
                />
            </div>
        </>
    );
}

EnquiriesIndex.layout = {
    breadcrumbs: [{ title: 'Enquiries', href: '/admin/enquiries' }],
};
