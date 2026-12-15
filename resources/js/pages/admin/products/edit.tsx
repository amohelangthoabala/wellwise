import { Form, Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowDown,
    ArrowLeft,
    ArrowUp,
    Download,
    ExternalLink,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { ConfirmAction } from '@/components/admin/confirm-action';
import type { ProductValues } from '@/components/admin/product-form';
import { ProductForm } from '@/components/admin/product-form';
import { StatusBadge } from '@/components/admin/status-badge';
import InputError from '@/components/input-error';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { date, fileSize } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { Option } from '@/types/admin';

type Product = ProductValues & { id: number; url: string };

type Movement = {
    id: number;
    change: number;
    reason: string;
    note: string | null;
    order: string | null;
    by: string | null;
    at: string;
};

function StockDialog({ product }: { product: Product }) {
    const [mode, setMode] = useState<'received' | 'count'>('received');

    return (
        <ConfirmAction
            action={`/admin/products/${product.id}/stock`}
            label="Adjust stock"
            title="Adjust stock"
            description={`There are ${product.stock ?? 0} on the shelf now. Every change is kept in the stock history.`}
            confirmLabel="Save"
            onOpen={() => setMode('received')}
        >
            {(errors) => (
                <>
                    <input type="hidden" name="mode" value={mode} />
                    <div
                        className="flex gap-2"
                        role="radiogroup"
                        aria-label="Kind of change"
                    >
                        {(
                            [
                                ['received', 'Received new stock'],
                                ['count', 'Correct the count'],
                            ] as const
                        ).map(([value, label]) => (
                            <Button
                                key={value}
                                type="button"
                                role="radio"
                                aria-checked={mode === value}
                                variant={mode === value ? 'default' : 'outline'}
                                size="sm"
                                onClick={() => setMode(value)}
                            >
                                {label}
                            </Button>
                        ))}
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="quantity">
                            {mode === 'received'
                                ? 'How many arrived?'
                                : 'How many are on the shelf now?'}
                        </Label>
                        <Input
                            id="quantity"
                            name="quantity"
                            type="number"
                            min={0}
                            required
                            autoFocus
                        />
                        <InputError
                            message={errors.quantity ?? errors.change}
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="note">
                            {mode === 'received'
                                ? 'Note (optional)'
                                : 'Why did it change?'}
                        </Label>
                        <Input
                            id="note"
                            name="note"
                            maxLength={255}
                            required={mode === 'count'}
                            placeholder={
                                mode === 'received'
                                    ? 'Printer delivery, invoice number…'
                                    : 'Stock take, 2 damaged…'
                            }
                        />
                        <InputError message={errors.note} />
                    </div>
                </>
            )}
        </ConfirmAction>
    );
}

export default function ProductEdit({
    product,
    images,
    files,
    movements,
    warnings,
    canDelete,
    statuses,
    categories,
}: {
    product: Product;
    images: { id: number; url: string; alt: string | null }[];
    files: {
        id: number;
        name: string;
        size: number;
        version: number;
        current: boolean;
        uploaded: string;
    }[];
    movements: Movement[];
    warnings: string[];
    canDelete: boolean;
    statuses: Option[];
    categories: string[];
}) {
    const name = [product.title, product.format].filter(Boolean).join(' • ');

    return (
        <>
            <Head title={name} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <Button variant="ghost" size="icon" asChild>
                            <Link
                                href="/admin/products"
                                aria-label="Back to products"
                            >
                                <ArrowLeft />
                            </Link>
                        </Button>
                        <h1 className="flex items-center gap-2 text-xl font-semibold">
                            {name}
                            <StatusBadge
                                status={product.status}
                                label={
                                    statuses.find(
                                        (s) => s.value === product.status,
                                    )?.label ?? product.status
                                }
                            />
                        </h1>
                    </div>
                    {product.status === 'published' && (
                        <Button variant="outline" asChild>
                            <a
                                href={product.url}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <ExternalLink /> View in shop
                            </a>
                        </Button>
                    )}
                </div>

                {warnings.map((warning) => (
                    <Alert key={warning}>
                        <AlertTriangle />
                        <AlertDescription>{warning}</AlertDescription>
                    </Alert>
                ))}

                <div className="grid gap-4 lg:grid-cols-3">
                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle className="text-base">Details</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ProductForm
                                action={`/admin/products/${product.id}`}
                                method="put"
                                values={product}
                                statuses={statuses}
                                categories={categories}
                                creating={false}
                            />
                        </CardContent>
                    </Card>

                    <div className="space-y-4">
                        {product.is_digital ? (
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        E-book file
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-4 text-sm">
                                    {files.length === 0 && (
                                        <p className="text-muted-foreground">
                                            No file uploaded yet.
                                        </p>
                                    )}
                                    {files.map((file) => (
                                        <div
                                            key={file.id}
                                            className={cn(
                                                'flex items-center justify-between gap-2',
                                                !file.current &&
                                                    'text-muted-foreground',
                                            )}
                                        >
                                            <div>
                                                <div className="font-medium">
                                                    v{file.version} ·{' '}
                                                    {file.name}
                                                </div>
                                                <div className="text-xs">
                                                    {fileSize(file.size)} ·{' '}
                                                    {date(file.uploaded)}
                                                    {file.current &&
                                                        ' · current'}
                                                </div>
                                            </div>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                asChild
                                            >
                                                <a
                                                    href={`/admin/product-files/${file.id}`}
                                                    aria-label={`Download version ${file.version}`}
                                                >
                                                    <Download />
                                                </a>
                                            </Button>
                                        </div>
                                    ))}
                                    <Form
                                        action={`/admin/products/${product.id}/files`}
                                        method="post"
                                        resetOnSuccess
                                        className="grid gap-2 border-t pt-4"
                                    >
                                        {({ errors, processing, progress }) => (
                                            <>
                                                <Label htmlFor="file">
                                                    {files.length
                                                        ? 'Upload a corrected version'
                                                        : 'Upload the PDF'}
                                                </Label>
                                                <Input
                                                    id="file"
                                                    name="file"
                                                    type="file"
                                                    accept="application/pdf"
                                                    required
                                                />
                                                <InputError
                                                    message={errors.file}
                                                />
                                                {progress && (
                                                    <progress
                                                        value={
                                                            progress.percentage
                                                        }
                                                        max={100}
                                                        className="w-full"
                                                    />
                                                )}
                                                <Button
                                                    disabled={processing}
                                                    size="sm"
                                                    className="w-fit"
                                                >
                                                    Upload
                                                </Button>
                                                <p className="text-xs text-muted-foreground">
                                                    Download links sent from now
                                                    on use the newest version.
                                                </p>
                                            </>
                                        )}
                                    </Form>
                                </CardContent>
                            </Card>
                        ) : (
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Stock
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-3">
                                    <div>
                                        <span className="text-3xl font-semibold tabular-nums">
                                            {product.stock ?? 0}
                                        </span>{' '}
                                        <span className="text-sm text-muted-foreground">
                                            on the shelf, after unpaid orders’
                                            holds
                                        </span>
                                    </div>
                                    <StockDialog product={product} />
                                </CardContent>
                            </Card>
                        )}

                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">
                                    Photos
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                {images.length === 0 && (
                                    <p className="text-sm text-muted-foreground">
                                        {['paperback', 'ebook'].includes(
                                            product.slug,
                                        )
                                            ? 'The shop shows the book cover until you add photos.'
                                            : 'No photos yet.'}
                                    </p>
                                )}
                                {images.map((image, index) => (
                                    <div key={image.id} className="flex gap-3">
                                        <img
                                            src={image.url}
                                            alt={image.alt ?? ''}
                                            className="size-16 shrink-0 rounded object-cover"
                                        />
                                        <div className="flex-1 space-y-2">
                                            <Form
                                                action={`/admin/product-images/${image.id}`}
                                                method="patch"
                                                options={{
                                                    preserveScroll: true,
                                                }}
                                                className="flex gap-2"
                                            >
                                                <Input
                                                    name="alt"
                                                    defaultValue={
                                                        image.alt ?? ''
                                                    }
                                                    aria-label="Photo description for screen readers"
                                                    maxLength={255}
                                                    className="h-8"
                                                />
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                >
                                                    Save
                                                </Button>
                                            </Form>
                                            <div className="flex gap-1">
                                                {index === 0 && (
                                                    <span className="mr-auto self-center text-xs text-muted-foreground">
                                                        Shown first
                                                    </span>
                                                )}
                                                {index > 0 && (
                                                    <Button
                                                        size="icon"
                                                        variant="ghost"
                                                        className="size-7"
                                                        aria-label="Move up"
                                                        onClick={() =>
                                                            router.patch(
                                                                `/admin/product-images/${image.id}`,
                                                                { move: 'up' },
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        <ArrowUp />
                                                    </Button>
                                                )}
                                                {index < images.length - 1 && (
                                                    <Button
                                                        size="icon"
                                                        variant="ghost"
                                                        className="size-7"
                                                        aria-label="Move down"
                                                        onClick={() =>
                                                            router.patch(
                                                                `/admin/product-images/${image.id}`,
                                                                {
                                                                    move: 'down',
                                                                },
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        <ArrowDown />
                                                    </Button>
                                                )}
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    className="size-7"
                                                    aria-label="Remove photo"
                                                    onClick={() =>
                                                        confirm(
                                                            'Remove this photo?',
                                                        ) &&
                                                        router.delete(
                                                            `/admin/product-images/${image.id}`,
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    <Trash2 />
                                                </Button>
                                            </div>
                                        </div>
                                    </div>
                                ))}
                                <Form
                                    action={`/admin/products/${product.id}/images`}
                                    method="post"
                                    resetOnSuccess
                                    options={{ preserveScroll: true }}
                                    className="grid gap-2 border-t pt-4"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <Label htmlFor="image">
                                                Add a photo
                                            </Label>
                                            <Input
                                                id="image"
                                                name="image"
                                                type="file"
                                                accept="image/jpeg,image/png,image/webp"
                                                required
                                            />
                                            <InputError
                                                message={errors.image}
                                            />
                                            <Input
                                                name="alt"
                                                placeholder="Describe the photo (optional)"
                                                maxLength={255}
                                                aria-label="Photo description"
                                            />
                                            <Button
                                                disabled={processing}
                                                size="sm"
                                                className="w-fit"
                                            >
                                                Upload
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            </CardContent>
                        </Card>

                        {canDelete && (
                            <ConfirmAction
                                action={`/admin/products/${product.id}`}
                                method="delete"
                                label="Delete product"
                                title={`Delete ${name}?`}
                                description="It has never been sold, so it can be deleted with its photos and files. This cannot be undone."
                                destructive
                            />
                        )}
                    </div>
                </div>

                {!product.is_digital && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Stock history
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            {movements.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No stock changes yet.
                                </p>
                            ) : (
                                <table className="w-full text-sm">
                                    <thead className="text-left text-muted-foreground">
                                        <tr>
                                            <th className="py-2 font-medium">
                                                When
                                            </th>
                                            <th className="py-2 font-medium">
                                                What
                                            </th>
                                            <th className="py-2 font-medium">
                                                By
                                            </th>
                                            <th className="py-2 text-right font-medium">
                                                Change
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {movements.map((m) => (
                                            <tr key={m.id} className="border-t">
                                                <td className="py-2 whitespace-nowrap text-muted-foreground">
                                                    {date(m.at)}
                                                </td>
                                                <td className="py-2">
                                                    {m.reason}
                                                    {m.order && (
                                                        <>
                                                            {' '}
                                                            <Link
                                                                href={`/admin/orders/${m.order}`}
                                                                className="underline"
                                                            >
                                                                {m.order}
                                                            </Link>
                                                        </>
                                                    )}
                                                    {m.note && (
                                                        <span className="text-muted-foreground">
                                                            {' '}
                                                            · {m.note}
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="py-2 text-muted-foreground">
                                                    {m.by ??
                                                        (m.order
                                                            ? 'Customer'
                                                            : '—')}
                                                </td>
                                                <td
                                                    className={cn(
                                                        'py-2 text-right tabular-nums',
                                                        m.change > 0
                                                            ? 'text-emerald-700 dark:text-emerald-400'
                                                            : 'text-red-700 dark:text-red-400',
                                                    )}
                                                >
                                                    {m.change > 0
                                                        ? `+${m.change}`
                                                        : m.change}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            )}
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}

ProductEdit.layout = {
    breadcrumbs: [{ title: 'Products', href: '/admin/products' }],
};
