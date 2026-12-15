import { Form, Head } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import { selectClass } from '@/components/admin/data-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { textareaClass } from '@/lib/admin';
import { defaultWording } from '@/site/defaults';

type Page = {
    slug: string;
    name: string;
    where: string;
    url: string;
    body: string | null;
    status: string;
};

export default function ContentPage({ page }: { page: Page }) {
    const builtIn = defaultWording[page.slug];

    return (
        <>
            <Head title={page.name} />
            <div className="flex max-w-3xl flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <Heading title={page.name} description={page.where} />
                    <Button variant="outline" asChild>
                        <a href={page.url} target="_blank" rel="noreferrer">
                            <ExternalLink /> View the page
                        </a>
                    </Button>
                </div>
                <Card>
                    <CardContent>
                        <Form
                            key={JSON.stringify(page)}
                            action={`/admin/pages/${page.slug}`}
                            method="put"
                            options={{ preserveScroll: true }}
                            className="grid gap-6"
                        >
                            {({ errors, processing, isDirty }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="body">Wording</Label>
                                        <textarea
                                            id="body"
                                            name="body"
                                            rows={10}
                                            defaultValue={
                                                page.body ?? builtIn ?? ''
                                            }
                                            placeholder="Write the text for this page."
                                            className={textareaClass}
                                        />
                                        {!page.body && builtIn && (
                                            <p className="text-xs text-muted-foreground">
                                                This is the built-in wording the
                                                page shows now. Edit it and
                                                publish to replace it.
                                            </p>
                                        )}
                                        <InputError message={errors.body} />
                                    </div>
                                    <div className="grid max-w-sm gap-2">
                                        <Label htmlFor="status">Status</Label>
                                        <select
                                            id="status"
                                            name="status"
                                            defaultValue={page.status}
                                            className={selectClass}
                                        >
                                            <option value="draft">
                                                Draft (the website keeps its
                                                current wording)
                                            </option>
                                            <option value="published">
                                                Published
                                            </option>
                                        </select>
                                        <InputError message={errors.status} />
                                    </div>
                                    <div className="flex items-center gap-3">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            Save
                                        </Button>
                                        {isDirty && (
                                            <span className="text-sm text-muted-foreground">
                                                Unsaved changes
                                            </span>
                                        )}
                                    </div>
                                </>
                            )}
                        </Form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

ContentPage.layout = {
    breadcrumbs: [
        { title: 'Content', href: '/admin/posts' },
        { title: 'Page wording', href: '/admin/pages' },
    ],
};
