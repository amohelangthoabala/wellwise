import { Head } from '@inertiajs/react';
import { PostForm } from '@/components/admin/post-form';
import Heading from '@/components/heading';
import { Card, CardContent } from '@/components/ui/card';

export default function PostCreate({ categories }: { categories: string[] }) {
    return (
        <>
            <Head title="New article" />
            <div className="flex max-w-3xl flex-1 flex-col gap-4 p-4">
                <Heading
                    title="New article"
                    description="Save it as a draft until it has been medically reviewed."
                />
                <Card>
                    <CardContent>
                        <PostForm
                            action="/admin/posts"
                            creating
                            categories={categories}
                            values={{
                                title: '',
                                slug: '',
                                category: null,
                                excerpt: null,
                                body: '',
                                author: null,
                                reviewed_by: null,
                                reviewed_at: null,
                                references: null,
                                image: null,
                                status: 'draft',
                                published_at: null,
                            }}
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

PostCreate.layout = {
    breadcrumbs: [
        { title: 'Content', href: '/admin/posts' },
        { title: 'New article', href: '/admin/posts/create' },
    ],
};
