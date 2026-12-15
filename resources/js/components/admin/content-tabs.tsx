import { ViewTabs } from '@/components/admin/view-tabs';

const paths = {
    posts: '/admin/posts',
    pages: '/admin/pages',
    reviews: '/admin/reviews',
} as const;

/** Switches between the owner's content sections. */
export function ContentTabs({
    current,
    pendingReviews = null,
}: {
    current: keyof typeof paths;
    pendingReviews?: number | null;
}) {
    return (
        <ViewTabs
            label="Content sections"
            current={current}
            views={[
                { value: 'posts', label: 'Articles', count: null },
                { value: 'pages', label: 'Page wording', count: null },
                {
                    value: 'reviews',
                    label: 'Reviews',
                    count: pendingReviews || null,
                },
            ]}
            href={(view) => paths[view as keyof typeof paths]}
        />
    );
}
