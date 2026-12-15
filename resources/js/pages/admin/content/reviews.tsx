import { Head, Link } from '@inertiajs/react';
import { Plus, Star } from 'lucide-react';
import { ConfirmAction } from '@/components/admin/confirm-action';
import { ContentTabs } from '@/components/admin/content-tabs';
import type { Column } from '@/components/admin/data-table';
import { DataTable } from '@/components/admin/data-table';
import { StatusBadge } from '@/components/admin/status-badge';
import { ViewTabs } from '@/components/admin/view-tabs';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import type { Option, Paginated, TableQuery } from '@/types/admin';

type ReviewRow = {
    id: number;
    product: string;
    name: string | null;
    from: string | null;
    rating: number;
    body: string;
    permission: boolean;
    status: string;
    statusLabel: string;
    at: string | null;
};

const stars = (n: number) => (
    <span className="flex" aria-label={`${n} out of 5`}>
        {Array.from({ length: 5 }, (_, i) => (
            <Star
                key={i}
                className={
                    i < n
                        ? 'size-3.5 fill-amber-400 text-amber-400'
                        : 'size-3.5 text-muted-foreground/40'
                }
            />
        ))}
    </span>
);

const columns: Column<ReviewRow>[] = [
    {
        key: 'body',
        label: 'Review',
        render: (r) => (
            <span className="block max-w-xl">
                <span className="line-clamp-3 block font-normal">
                    “{r.body}”
                </span>
                <span className="mt-1 block text-xs font-normal text-muted-foreground">
                    {r.name ?? 'No name shown'}
                    {r.from && ` · ${r.from}`} · {r.product}
                </span>
            </span>
        ),
    },
    {
        key: 'rating',
        label: 'Rating',
        sortable: true,
        render: (r) => stars(r.rating),
    },
    {
        key: 'status',
        label: 'Status',
        render: (r) => (
            <span className="flex flex-col items-start gap-1">
                <StatusBadge
                    status={r.status}
                    label={r.statusLabel}
                    tone={r.status === 'rejected' ? 'neutral' : undefined}
                />
                {!r.permission && (
                    <span className="text-xs text-muted-foreground">
                        No permission yet
                    </span>
                )}
            </span>
        ),
    },
    {
        key: 'actions',
        label: '',
        align: 'right',
        render: (r) => (
            <span
                className="flex justify-end gap-2"
                onClick={(e) => e.stopPropagation()}
            >
                {r.status !== 'approved' && r.permission && (
                    <ConfirmAction
                        action={`/admin/reviews/${r.id}/decision`}
                        label="Show"
                        variant="outline"
                        title="Show this review on the website?"
                        description={`It appears on the ${r.product} page${r.name ? `, signed ${r.name}` : ' without a name'}.`}
                        confirmLabel="Show it"
                    >
                        {() => (
                            <input
                                type="hidden"
                                name="status"
                                value="approved"
                            />
                        )}
                    </ConfirmAction>
                )}
                {r.status === 'approved' && (
                    <ConfirmAction
                        action={`/admin/reviews/${r.id}/decision`}
                        label="Hide"
                        variant="outline"
                        title="Take this review off the website?"
                        description="It stays here under Not shown, and you can show it again later."
                        confirmLabel="Hide it"
                    >
                        {() => (
                            <input
                                type="hidden"
                                name="status"
                                value="rejected"
                            />
                        )}
                    </ConfirmAction>
                )}
            </span>
        ),
    },
];

export default function Reviews({
    reviews,
    query,
    views,
    products,
}: {
    reviews: Paginated<ReviewRow>;
    query: TableQuery;
    views: (Option & { count: number | null })[];
    products: Option[];
}) {
    const pending = views.find((v) => v.value === 'pending')?.count ?? 0;

    return (
        <>
            <Head title="Reviews" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <Heading
                        title="Content"
                        description="Articles on the Learn pages, the wording on other pages, and reader reviews."
                    />
                    <Button asChild>
                        <Link href="/admin/reviews/create">
                            <Plus /> Add a review
                        </Link>
                    </Button>
                </div>
                <ContentTabs current="reviews" pendingReviews={pending} />
                <p className="text-sm text-muted-foreground">
                    Reviews appear on their book's page in the shop. Add the
                    ones readers send you by email or WhatsApp, and show only
                    those the reader agreed to share.
                </p>
                <ViewTabs
                    label="Review views"
                    views={views}
                    current={query.view ?? 'pending'}
                    href={(view) => `/admin/reviews?view=${view}`}
                />
                <DataTable
                    rows={reviews}
                    columns={columns}
                    query={query}
                    filters={[
                        { name: 'product', label: 'Book', options: products },
                    ]}
                    rowKey={(r) => r.id}
                    rowHref={(r) => `/admin/reviews/${r.id}/edit`}
                    searchPlaceholder="Words in the review or name"
                    empty="No reviews here."
                />
            </div>
        </>
    );
}

Reviews.layout = {
    breadcrumbs: [
        { title: 'Content', href: '/admin/posts' },
        { title: 'Reviews', href: '/admin/reviews' },
    ],
};
