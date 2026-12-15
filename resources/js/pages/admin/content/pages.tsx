import { Head, Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { ContentTabs } from '@/components/admin/content-tabs';
import { StatusBadge } from '@/components/admin/status-badge';
import Heading from '@/components/heading';
import { date } from '@/lib/admin';

type PageRow = {
    slug: string;
    name: string;
    where: string;
    url: string;
    state: 'published' | 'draft' | 'default';
    updated_at: string | null;
};

const stateLabel = {
    published: 'Your wording',
    draft: 'Draft saved',
    default: 'Built-in wording',
};

export default function ContentPages({
    pages,
    pendingReviews,
}: {
    pages: PageRow[];
    pendingReviews: number;
}) {
    return (
        <>
            <Head title="Page wording" />
            <div className="flex max-w-3xl flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Content"
                    description="Articles on the Learn pages, the wording on other pages, and reader reviews."
                />
                <ContentTabs current="pages" pendingReviews={pendingReviews} />
                <p className="text-sm text-muted-foreground">
                    The website's pages keep their design; here you change the
                    words in them. Until you publish your own wording, each page
                    shows the text it was built with. The policies are still
                    marked “Draft for professional review” until you publish
                    reviewed versions.
                </p>
                <div className="divide-y rounded-lg border">
                    {pages.map((p) => (
                        <Link
                            key={p.slug}
                            href={`/admin/pages/${p.slug}`}
                            className="flex items-center gap-4 px-4 py-3 hover:bg-muted/50"
                        >
                            <span className="flex-1">
                                <span className="block font-medium">
                                    {p.name}
                                </span>
                                <span className="block text-xs text-muted-foreground">
                                    {p.where}
                                    {p.updated_at &&
                                        ` Last saved ${date(p.updated_at)}.`}
                                </span>
                            </span>
                            <StatusBadge
                                status={p.state}
                                label={stateLabel[p.state]}
                            />
                            <ChevronRight className="size-4 text-muted-foreground" />
                        </Link>
                    ))}
                </div>
            </div>
        </>
    );
}

ContentPages.layout = {
    breadcrumbs: [
        { title: 'Content', href: '/admin/posts' },
        { title: 'Page wording', href: '/admin/pages' },
    ],
};
