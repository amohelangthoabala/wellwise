import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { ContentTabs } from '@/components/admin/content-tabs';
import type { Column } from '@/components/admin/data-table';
import { DataTable } from '@/components/admin/data-table';
import { StatusBadge } from '@/components/admin/status-badge';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { date } from '@/lib/admin';
import type { Option, Paginated, TableQuery } from '@/types/admin';

type PostRow = {
    id: number;
    title: string;
    slug: string;
    category: string | null;
    author: string | null;
    status: string;
    statusLabel: string;
    published_at: string | null;
};

const columns: Column<PostRow>[] = [
    {
        key: 'title',
        label: 'Article',
        sortable: true,
        render: (p) => (
            <span>
                <span className="block">{p.title}</span>
                <span className="block text-xs font-normal text-muted-foreground">
                    /learn/{p.slug}
                </span>
            </span>
        ),
    },
    {
        key: 'category',
        label: 'Category',
        render: (p) => p.category ?? '—',
    },
    { key: 'author', label: 'Author', render: (p) => p.author ?? '—' },
    {
        key: 'published_at',
        label: 'Published',
        sortable: true,
        render: (p) => (
            <span className="text-muted-foreground">
                {date(p.published_at)}
            </span>
        ),
    },
    {
        key: 'status',
        label: 'Status',
        render: (p) => <StatusBadge status={p.status} label={p.statusLabel} />,
    },
];

export default function PostsIndex({
    posts,
    query,
    statuses,
    categories,
    pendingReviews,
}: {
    posts: Paginated<PostRow>;
    query: TableQuery;
    statuses: Option[];
    categories: string[];
    pendingReviews: number;
}) {
    return (
        <>
            <Head title="Articles" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <Heading
                        title="Content"
                        description="Articles on the Learn pages, the wording on other pages, and reader reviews."
                    />
                    <Button asChild>
                        <Link href="/admin/posts/create">
                            <Plus /> New article
                        </Link>
                    </Button>
                </div>
                <ContentTabs current="posts" pendingReviews={pendingReviews} />
                <DataTable
                    rows={posts}
                    columns={columns}
                    query={query}
                    filters={[
                        { name: 'status', label: 'Status', options: statuses },
                        {
                            name: 'category',
                            label: 'Category',
                            options: categories.map((c) => ({
                                value: c,
                                label: c,
                            })),
                        },
                    ]}
                    rowKey={(p) => p.id}
                    rowHref={(p) => `/admin/posts/${p.id}/edit`}
                    searchPlaceholder="Title, address or author"
                    empty="No articles yet."
                />
            </div>
        </>
    );
}

PostsIndex.layout = {
    breadcrumbs: [{ title: 'Content', href: '/admin/posts' }],
};
