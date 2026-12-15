import { Head } from '@inertiajs/react';
import { ProductForm } from '@/components/admin/product-form';
import Heading from '@/components/heading';
import { Card, CardContent } from '@/components/ui/card';
import type { Option } from '@/types/admin';

export default function ProductCreate({
    statuses,
    categories,
    nextSort,
}: {
    statuses: Option[];
    categories: string[];
    nextSort: number;
}) {
    return (
        <>
            <Head title="New product" />
            <div className="flex max-w-3xl flex-1 flex-col gap-4 p-4">
                <Heading
                    title="New product"
                    description="Start as a draft; publish it once the price, photo and stock are ready."
                />
                <Card>
                    <CardContent>
                        <ProductForm
                            action="/admin/products"
                            method="post"
                            creating
                            statuses={statuses}
                            categories={categories}
                            values={{
                                title: '',
                                format: '',
                                slug: '',
                                category: 'Books',
                                description: '',
                                faq: [],
                                price_zar: null,
                                is_digital: false,
                                stock: 0,
                                low_stock_threshold: 20,
                                available_from: null,
                                status: 'draft',
                                sort: nextSort,
                            }}
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

ProductCreate.layout = {
    breadcrumbs: [
        { title: 'Products', href: '/admin/products' },
        { title: 'New', href: '/admin/products/create' },
    ],
};
