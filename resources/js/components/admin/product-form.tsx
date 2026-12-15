import { Form } from '@inertiajs/react';
import { Plus, X } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { selectClass } from '@/components/admin/data-table';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { textareaClass } from '@/lib/admin';
import type { Option } from '@/types/admin';

export type ProductValues = {
    title: string;
    format: string | null;
    slug: string;
    category: string;
    description: string | null;
    faq: string[];
    price_zar: string | null;
    is_digital: boolean;
    stock: number | null;
    low_stock_threshold: number | null;
    available_from: string | null;
    status: string;
    sort: number;
};

const slugify = (text: string) =>
    text
        .toLowerCase()
        .normalize('NFKD')
        .replace(/[^\w\s-]/g, '')
        .trim()
        .replace(/[\s_-]+/g, '-');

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

/** The product details form, shared by Create and Edit. */
export function ProductForm({
    action,
    method,
    values,
    statuses,
    categories,
    creating,
}: {
    action: string;
    method: 'post' | 'put';
    values: ProductValues;
    statuses: Option[];
    categories: string[];
    creating: boolean;
}) {
    const [digital, setDigital] = useState(values.is_digital);
    const [title, setTitle] = useState(values.title);
    const [format, setFormat] = useState(values.format ?? '');
    const [slug, setSlug] = useState(values.slug);
    const [slugEdited, setSlugEdited] = useState(!creating);
    const [faq, setFaq] = useState<string[]>(
        values.faq.length ? values.faq : [''],
    );

    const autoSlug = (nextTitle: string, nextFormat: string) => {
        if (!slugEdited) {
            setSlug(slugify(`${nextTitle} ${nextFormat}`));
        }
    };

    return (
        <Form
            action={action}
            method={method}
            options={{ preserveScroll: true }}
            className="space-y-6"
        >
            {({ errors, processing, isDirty }) => (
                <>
                    {creating && (
                        <fieldset className="grid gap-2">
                            <legend className="mb-2 text-sm font-medium">
                                Type
                            </legend>
                            <input
                                type="hidden"
                                name="is_digital"
                                value={digital ? '1' : '0'}
                            />
                            <div className="flex flex-wrap gap-2">
                                {[
                                    [
                                        false,
                                        'Printed',
                                        'Kept in stock and delivered or collected',
                                    ],
                                    [
                                        true,
                                        'E-book',
                                        'A PDF customers download after paying',
                                    ],
                                ].map(([value, label, hint]) => (
                                    <button
                                        key={String(value)}
                                        type="button"
                                        onClick={() =>
                                            setDigital(value as boolean)
                                        }
                                        aria-pressed={digital === value}
                                        className="flex-1 rounded-lg border p-3 text-left text-sm aria-pressed:border-foreground aria-pressed:ring-1 aria-pressed:ring-foreground"
                                    >
                                        <div className="font-medium">
                                            {label as string}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {hint as string}
                                        </div>
                                    </button>
                                ))}
                            </div>
                            <p className="text-xs text-muted-foreground">
                                This cannot be changed later.
                            </p>
                        </fieldset>
                    )}

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field id="title" label="Title" error={errors.title}>
                            <Input
                                id="title"
                                name="title"
                                required
                                maxLength={255}
                                value={title}
                                onChange={(e) => {
                                    setTitle(e.target.value);
                                    autoSlug(e.target.value, format);
                                }}
                            />
                        </Field>
                        <Field
                            id="format"
                            label="Edition or format"
                            hint="For example A5 paperback or PDF e-book"
                            error={errors.format}
                        >
                            <Input
                                id="format"
                                name="format"
                                maxLength={64}
                                value={format}
                                onChange={(e) => {
                                    setFormat(e.target.value);
                                    autoSlug(title, e.target.value);
                                }}
                            />
                        </Field>
                        <Field
                            id="slug"
                            label="Web address"
                            hint={`wellwise…/shop/${slug || '…'}${creating ? '' : ' · changing it breaks links already shared'}`}
                            error={errors.slug}
                        >
                            <Input
                                id="slug"
                                name="slug"
                                required
                                maxLength={255}
                                value={slug}
                                onChange={(e) => {
                                    setSlugEdited(true);
                                    setSlug(slugify(e.target.value));
                                }}
                            />
                        </Field>
                        <Field
                            id="category"
                            label="Category"
                            error={errors.category}
                        >
                            <Input
                                id="category"
                                name="category"
                                required
                                maxLength={64}
                                list="categories"
                                defaultValue={values.category}
                            />
                            <datalist id="categories">
                                {categories.map((c) => (
                                    <option key={c} value={c} />
                                ))}
                            </datalist>
                        </Field>
                    </div>

                    <Field
                        id="description"
                        label="Description"
                        error={errors.description}
                    >
                        <textarea
                            id="description"
                            name="description"
                            maxLength={5000}
                            rows={4}
                            className={textareaClass}
                            defaultValue={values.description ?? ''}
                        />
                    </Field>

                    <div className="grid gap-2">
                        <Label>Questions and answers</Label>
                        <p className="text-xs text-muted-foreground">
                            Each line shows as its own paragraph under the
                            product.
                        </p>
                        {faq.map((item, index) => (
                            <div key={index} className="flex gap-2">
                                <Input
                                    name="faq[]"
                                    aria-label={`Question and answer ${index + 1}`}
                                    maxLength={1000}
                                    value={item}
                                    onChange={(e) =>
                                        setFaq(
                                            faq.map((f, i) =>
                                                i === index
                                                    ? e.target.value
                                                    : f,
                                            ),
                                        )
                                    }
                                />
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Remove"
                                    onClick={() =>
                                        setFaq(
                                            faq.length > 1
                                                ? faq.filter(
                                                      (_, i) => i !== index,
                                                  )
                                                : [''],
                                        )
                                    }
                                >
                                    <X />
                                </Button>
                            </div>
                        ))}
                        <InputError message={errors.faq} />
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            className="w-fit"
                            onClick={() => setFaq([...faq, ''])}
                            disabled={faq.length >= 20}
                        >
                            <Plus /> Add a line
                        </Button>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-3">
                        <Field
                            id="price_zar"
                            label="Price (ZAR)"
                            hint="Lesotho prices convert from this"
                            error={errors.price_zar}
                        >
                            <Input
                                id="price_zar"
                                name="price_zar"
                                type="number"
                                min={0}
                                step="0.01"
                                defaultValue={values.price_zar ?? ''}
                            />
                        </Field>
                        {!digital && creating && (
                            <Field
                                id="stock"
                                label="Opening stock"
                                hint="Recorded in the stock history"
                                error={errors.stock}
                            >
                                <Input
                                    id="stock"
                                    name="stock"
                                    type="number"
                                    min={0}
                                    defaultValue={values.stock ?? 0}
                                />
                            </Field>
                        )}
                        {!digital && (
                            <Field
                                id="low_stock_threshold"
                                label="Warn when stock falls to"
                                error={errors.low_stock_threshold}
                            >
                                <Input
                                    id="low_stock_threshold"
                                    name="low_stock_threshold"
                                    type="number"
                                    min={0}
                                    defaultValue={
                                        values.low_stock_threshold ?? ''
                                    }
                                />
                            </Field>
                        )}
                    </div>

                    <div className="grid gap-4 sm:grid-cols-3">
                        <Field
                            id="available_from"
                            label="On sale from"
                            hint="Leave empty to sell straight away"
                            error={errors.available_from}
                        >
                            <Input
                                id="available_from"
                                name="available_from"
                                type="date"
                                defaultValue={values.available_from ?? ''}
                            />
                        </Field>
                        <Field
                            id="status"
                            label="Status"
                            hint="Only Published products show in the shop"
                            error={errors.status}
                        >
                            <select
                                id="status"
                                name="status"
                                className={selectClass}
                                defaultValue={values.status}
                            >
                                {statuses.map((s) => (
                                    <option key={s.value} value={s.value}>
                                        {s.label}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field
                            id="sort"
                            label="Position in the shop"
                            hint="Lower numbers show first"
                            error={errors.sort}
                        >
                            <Input
                                id="sort"
                                name="sort"
                                type="number"
                                min={0}
                                required
                                defaultValue={values.sort}
                            />
                        </Field>
                    </div>

                    <div className="flex items-center gap-3">
                        <Button disabled={processing}>
                            {creating ? 'Create product' : 'Save changes'}
                        </Button>
                        {!creating && isDirty && (
                            <span className="text-sm text-muted-foreground">
                                Unsaved changes
                            </span>
                        )}
                    </div>
                </>
            )}
        </Form>
    );
}
