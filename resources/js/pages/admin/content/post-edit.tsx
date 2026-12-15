import { Head } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import { ConfirmAction } from '@/components/admin/confirm-action';
import type { PostValues } from '@/components/admin/post-form';
import { PostForm } from '@/components/admin/post-form';
import { StatusBadge } from '@/components/admin/status-badge';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

type Post = PostValues & { id: number; state: string };

const stateLabel: Record<string, string> = {
    draft: 'Draft',
    scheduled: 'Scheduled',
    published: 'Published',
};

export default function PostEdit({
    post,
    categories,
}: {
    post: Post;
    categories: string[];
}) {
    return (
        <>
            <Head title={post.title} />
            <div className="flex max-w-3xl flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="flex flex-wrap items-center gap-3">
                        <Heading title={post.title} />
                        <StatusBadge
                            status={post.state}
                            label={stateLabel[post.state]}
                        />
                    </div>
                    {post.state === 'published' && (
                        <Button variant="outline" asChild>
                            <a
                                href={`/learn/${post.slug}`}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <ExternalLink /> View on the website
                            </a>
                        </Button>
                    )}
                </div>
                <Card>
                    <CardContent>
                        <PostForm
                            key={JSON.stringify(post)}
                            action={`/admin/posts/${post.id}`}
                            categories={categories}
                            values={post}
                        />
                    </CardContent>
                </Card>
                <div>
                    <ConfirmAction
                        action={`/admin/posts/${post.id}`}
                        method="delete"
                        label="Delete article"
                        variant="outline"
                        destructive
                        title={`Delete “${post.title}”?`}
                        description="It is removed from the website for good, with its picture. To take it down for now, set it back to Draft instead."
                    />
                </div>
            </div>
        </>
    );
}

PostEdit.layout = {
    breadcrumbs: [{ title: 'Content', href: '/admin/posts' }],
};
