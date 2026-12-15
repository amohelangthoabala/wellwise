import { Form, Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { ConfirmAction } from '@/components/admin/confirm-action';
import { selectClass } from '@/components/admin/data-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { textareaClass } from '@/lib/admin';
import type { Option } from '@/types/admin';

type Review = {
    id: number;
    product_id: number;
    display_name: string | null;
    rating: number;
    body: string;
    permission: boolean;
    status: string;
    from: string | null;
    order: string | null;
};

function Field({
    id,
    label,
    hint,
    error,
    children,
}: {
    id: string;
    label: string;
    hint?: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="grid content-start gap-2">
            <Label htmlFor={id}>{label}</Label>
            {children}
            {hint && <p className="text-xs text-muted-foreground">{hint}</p>}
            <InputError message={error} />
        </div>
    );
}

export default function ReviewForm({
    review,
    products,
}: {
    review: Review | null;
    products: Option[];
}) {
    const [permission, setPermission] = useState(review?.permission ?? false);

    return (
        <>
            <Head title={review ? 'Review' : 'Add a review'} />
            <div className="flex max-w-3xl flex-1 flex-col gap-4 p-4">
                <Heading
                    title={review ? 'Review' : 'Add a review'}
                    description={
                        review?.from
                            ? `Sent by ${review.from}${review.order ? ` after order ${review.order}` : ''}.`
                            : 'A review a reader sent you, to show on the book’s page in the shop.'
                    }
                />
                <Card>
                    <CardContent>
                        <Form
                            action={
                                review
                                    ? `/admin/reviews/${review.id}`
                                    : '/admin/reviews'
                            }
                            method={review ? 'put' : 'post'}
                            className="grid gap-6"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <div className="grid gap-4 sm:grid-cols-[1fr_8rem]">
                                        <Field
                                            id="product_id"
                                            label="Book"
                                            error={errors.product_id}
                                        >
                                            <select
                                                id="product_id"
                                                name="product_id"
                                                defaultValue={
                                                    review?.product_id ??
                                                    products[0]?.value
                                                }
                                                className={selectClass}
                                            >
                                                {products.map((p) => (
                                                    <option
                                                        key={p.value}
                                                        value={p.value}
                                                    >
                                                        {p.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </Field>
                                        <Field
                                            id="rating"
                                            label="Stars"
                                            error={errors.rating}
                                        >
                                            <select
                                                id="rating"
                                                name="rating"
                                                defaultValue={
                                                    review?.rating ?? 5
                                                }
                                                className={selectClass}
                                            >
                                                {[5, 4, 3, 2, 1].map((n) => (
                                                    <option key={n} value={n}>
                                                        {n}
                                                    </option>
                                                ))}
                                            </select>
                                        </Field>
                                    </div>
                                    <Field
                                        id="body"
                                        label="What they said"
                                        error={errors.body}
                                    >
                                        <textarea
                                            id="body"
                                            name="body"
                                            required
                                            rows={5}
                                            maxLength={2000}
                                            defaultValue={review?.body ?? ''}
                                            className={textareaClass}
                                        />
                                    </Field>
                                    <Field
                                        id="display_name"
                                        label="Name to show"
                                        hint="As the reader wants to be named, e.g. “Mother of two, Maseru”. Empty shows no name."
                                        error={errors.display_name}
                                    >
                                        <Input
                                            id="display_name"
                                            name="display_name"
                                            maxLength={100}
                                            defaultValue={
                                                review?.display_name ?? ''
                                            }
                                        />
                                    </Field>
                                    <div className="grid content-start gap-2">
                                        <div className="flex items-center gap-2">
                                            <input
                                                type="hidden"
                                                name="permission"
                                                value={permission ? '1' : '0'}
                                            />
                                            <Checkbox
                                                id="permission"
                                                checked={permission}
                                                onCheckedChange={(v) =>
                                                    setPermission(v === true)
                                                }
                                            />
                                            <Label htmlFor="permission">
                                                The reader agreed to have this
                                                shown on the website
                                            </Label>
                                        </div>
                                        <InputError
                                            message={errors.permission}
                                        />
                                    </div>
                                    <Field
                                        id="status"
                                        label="Status"
                                        error={errors.status}
                                    >
                                        <select
                                            id="status"
                                            name="status"
                                            defaultValue={
                                                review?.status ?? 'pending'
                                            }
                                            className={`${selectClass} max-w-sm`}
                                        >
                                            <option value="pending">
                                                Waiting
                                            </option>
                                            <option value="approved">
                                                On the website
                                            </option>
                                            <option value="rejected">
                                                Not shown
                                            </option>
                                        </select>
                                    </Field>
                                    <div>
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            {review ? 'Save' : 'Add review'}
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </CardContent>
                </Card>
                {review && (
                    <div>
                        <ConfirmAction
                            action={`/admin/reviews/${review.id}`}
                            method="delete"
                            label="Delete review"
                            variant="outline"
                            destructive
                            title="Delete this review?"
                            description="It is removed for good. To take it off the website only, set it to Not shown."
                        />
                    </div>
                )}
            </div>
        </>
    );
}

ReviewForm.layout = {
    breadcrumbs: [
        { title: 'Content', href: '/admin/posts' },
        { title: 'Reviews', href: '/admin/reviews' },
    ],
};
