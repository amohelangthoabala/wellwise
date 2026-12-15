import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { selectClass } from '@/components/admin/data-table';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { textareaClass } from '@/lib/admin';

export type PostValues = {
    title: string;
    slug: string;
    category: string | null;
    excerpt: string | null;
    body: string;
    author: string | null;
    reviewed_by: string | null;
    reviewed_at: string | null;
    references: string | null;
    image: string | null;
    status: string;
    published_at: string | null;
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

/** The article form, shared by Create and Edit. Sends files, so it posts with _method=put to edit. */
export function PostForm({
    action,
    values,
    categories,
    creating = false,
}: {
    action: string;
    values: PostValues;
    categories: string[];
    creating?: boolean;
}) {
    const [slug, setSlug] = useState(values.slug);
    const [slugEdited, setSlugEdited] = useState(!creating);
    const [removeImage, setRemoveImage] = useState(false);

    return (
        <Form
            action={action}
            method="post"
            options={{ preserveScroll: true }}
            className="grid gap-6"
        >
            {({ errors, processing, isDirty }) => (
                <>
                    {!creating && (
                        <input type="hidden" name="_method" value="put" />
                    )}
                    <Field id="title" label="Title" error={errors.title}>
                        <Input
                            id="title"
                            name="title"
                            required
                            defaultValue={values.title}
                            onChange={(e) =>
                                !slugEdited && setSlug(slugify(e.target.value))
                            }
                        />
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            id="slug"
                            label="Web address"
                            hint={`wellwise…/learn/${slug || '…'}`}
                            error={errors.slug}
                        >
                            <Input
                                id="slug"
                                name="slug"
                                value={slug}
                                onChange={(e) => {
                                    setSlugEdited(true);
                                    setSlug(e.target.value);
                                }}
                            />
                        </Field>
                        <Field
                            id="category"
                            label="Category"
                            hint="Readers can filter articles by category."
                            error={errors.category}
                        >
                            <Input
                                id="category"
                                name="category"
                                list="post-categories"
                                defaultValue={values.category ?? ''}
                                placeholder="e.g. Periods"
                            />
                            <datalist id="post-categories">
                                {categories.map((c) => (
                                    <option key={c} value={c} />
                                ))}
                            </datalist>
                        </Field>
                    </div>
                    <Field
                        id="excerpt"
                        label="Summary"
                        hint="One or two sentences shown in article lists."
                        error={errors.excerpt}
                    >
                        <textarea
                            id="excerpt"
                            name="excerpt"
                            rows={2}
                            maxLength={500}
                            defaultValue={values.excerpt ?? ''}
                            className={textareaClass}
                        />
                    </Field>
                    <Field id="body" label="Article" error={errors.body}>
                        <textarea
                            id="body"
                            name="body"
                            required
                            rows={14}
                            defaultValue={values.body}
                            className={textareaClass}
                        />
                    </Field>
                    <Field
                        id="image"
                        label="Picture"
                        hint="JPG or PNG, up to 5 MB."
                        error={errors.image}
                    >
                        {values.image && !removeImage && (
                            <img
                                src={values.image}
                                alt=""
                                className="h-32 w-fit rounded-md border object-cover"
                            />
                        )}
                        <Input
                            id="image"
                            name="image"
                            type="file"
                            accept="image/*"
                        />
                        {values.image && (
                            <div className="flex items-center gap-2">
                                <input
                                    type="hidden"
                                    name="remove_image"
                                    value={removeImage ? '1' : '0'}
                                />
                                <Checkbox
                                    id="remove_image"
                                    checked={removeImage}
                                    onCheckedChange={(v) =>
                                        setRemoveImage(v === true)
                                    }
                                />
                                <Label htmlFor="remove_image">
                                    Remove the current picture
                                </Label>
                            </div>
                        )}
                    </Field>

                    <fieldset className="grid gap-4 rounded-lg border p-4">
                        <legend className="px-1 text-sm font-medium">
                            Medical review
                        </legend>
                        <p className="-mt-2 text-xs text-muted-foreground">
                            Needed before the article can be published, as on
                            the original site. All three show at the end of the
                            article.
                        </p>
                        <div className="grid gap-4 sm:grid-cols-3">
                            <Field
                                id="author"
                                label="Author"
                                error={errors.author}
                            >
                                <Input
                                    id="author"
                                    name="author"
                                    defaultValue={values.author ?? ''}
                                />
                            </Field>
                            <Field
                                id="reviewed_by"
                                label="Reviewed by"
                                hint="Kept for your records."
                                error={errors.reviewed_by}
                            >
                                <Input
                                    id="reviewed_by"
                                    name="reviewed_by"
                                    defaultValue={values.reviewed_by ?? ''}
                                />
                            </Field>
                            <Field
                                id="reviewed_at"
                                label="Review date"
                                error={errors.reviewed_at}
                            >
                                <Input
                                    id="reviewed_at"
                                    name="reviewed_at"
                                    type="date"
                                    defaultValue={values.reviewed_at ?? ''}
                                />
                            </Field>
                        </div>
                        <Field
                            id="references"
                            label="References"
                            error={errors.references}
                        >
                            <textarea
                                id="references"
                                name="references"
                                rows={3}
                                defaultValue={values.references ?? ''}
                                className={textareaClass}
                            />
                        </Field>
                    </fieldset>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field id="status" label="Status" error={errors.status}>
                            <select
                                id="status"
                                name="status"
                                defaultValue={values.status}
                                className={selectClass}
                            >
                                <option value="draft">
                                    Draft (not on the website)
                                </option>
                                <option value="published">Published</option>
                            </select>
                        </Field>
                        <Field
                            id="published_at"
                            label="Publish date"
                            hint="Lesotho time. Empty means now; a future date schedules it."
                            error={errors.published_at}
                        >
                            <Input
                                id="published_at"
                                name="published_at"
                                type="datetime-local"
                                defaultValue={values.published_at ?? ''}
                            />
                        </Field>
                    </div>

                    <div className="flex items-center gap-3">
                        <Button type="submit" disabled={processing}>
                            {creating ? 'Create article' : 'Save'}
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
