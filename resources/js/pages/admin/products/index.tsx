import { Head, Link } from '@inertiajs/react';
import { BookOpen, Plus } from 'lucide-react';
import type { Column } from '@/components/admin/data-table';
import { DataTable } from '@/components/admin/data-table';
import { StatusBadge } from '@/components/admin/status-badge';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { money } from '@/lib/admin';
import type { Option, Paginated, TableQuery } from '@/types/admin';

type ProductRow = {
    id: number;
    name: string;
    slug: string;
    category: string;
    price: number | null;
    digital: boolean;
    stock: number | null;
    low: boolean;
    status: string;
    statusLabel: string;
    image: string | null;
};

const columns: Column<ProductRow>[] = [
    {
        key: 'title',
        label: 'Product',
        sortable: true,
        render: (p) => (
            <span className="flex items-center gap-3">
                {p.image ? (
                    <img
                        src={p.image}
                        alt=""
                        className="size-10 rounded object-cover"
                    />
                ) : (
                    <span className="flex size-10 items-center justify-center rounded bg-muted">
                        <BookOpen className="size-4 text-muted-foreground" />
                    </span>
                )}
                <span>
                    <span className="block">{p.name}</span>
                    <span className="block text-xs font-normal text-muted-foreground">
                        /shop/{p.slug}
                    </span>
                </span>
            </span>
        ),
    },
    { key: 'category', label: 'Category', render: (p) => p.category },
    {
        key: 'price_zar',
        label: 'Price',
        sortable: true,
        align: 'right',
        render: (p) =>
            p.price === null ? (
                <span className="text-muted-foreground">Not set</span>
            ) : (
                money('ZAR', p.price)
            ),
    },
    {
        key: 'stock',
        label: 'Stock',
        sortable: true,
        align: 'right',
        render: (p) =>
            p.digital ? (
                <span className="text-muted-foreground">E-book</span>
            ) : (
                <span
                    className={
                        p.low
                            ? 'font-medium text-amber-700 dark:text-amber-400'
                            : undefined
                    }
                >
                    {p.stock ?? 0}
                    {p.low && ' · low'}
                </span>
            ),
    },
    {
        key: 'status',
        label: 'Status',
        render: (p) => <StatusBadge status={p.status} label={p.statusLabel} />,
    },
];

export default function ProductsIndex({
    products,
    query,
    statuses,
    categories,
}: {
    products: Paginated<ProductRow>;
    query: TableQuery;
    statuses: Option[];
    categories: string[];
}) {
    return (
        <>
            <Head title="Products" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <Heading
                        title="Products"
                        description="Books and resources in the shop, their prices and stock."
                    />
                    <Button asChild>
                        <Link href="/admin/products/create">
                            <Plus /> New product
                        </Link>
                    </Button>
                </div>
                <DataTable
                    rows={products}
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
                        {
                            name: 'stock',
                            label: 'Stock',
                            options: [{ value: 'low', label: 'Low stock' }],
                        },
                    ]}
                    rowKey={(p) => p.id}
                    rowHref={(p) => `/admin/products/${p.id}/edit`}
                    searchPlaceholder="Title, edition or web address"
                    empty="No products match."
                />
            </div>
        </>
    );
}

ProductsIndex.layout = {
    breadcrumbs: [{ title: 'Products', href: '/admin/products' }],
};
