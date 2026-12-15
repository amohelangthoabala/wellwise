import { Head } from '@inertiajs/react';
import { DiscountForm } from '@/components/admin/discount-form';
import Heading from '@/components/heading';
import { Card, CardContent } from '@/components/ui/card';

export default function DiscountCreate() {
    return (
        <>
            <Head title="New discount code" />
            <div className="flex max-w-3xl flex-1 flex-col gap-4 p-4">
                <Heading
                    title="New discount code"
                    description="A percentage off the books in an order. Each order can use one code."
                />
                <Card>
                    <CardContent>
                        <DiscountForm
                            action="/admin/discounts"
                            creating
                            values={{
                                code: '',
                                percent: 10,
                                starts_on: null,
                                ends_on: null,
                                max_uses: null,
                                is_active: true,
                            }}
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

DiscountCreate.layout = {
    breadcrumbs: [
        { title: 'Discount codes', href: '/admin/discounts' },
        { title: 'New', href: '/admin/discounts/create' },
    ],
};
