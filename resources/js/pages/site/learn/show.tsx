import { Link } from '@inertiajs/react';
import {
    ArticleListing,
    Inside,
    NewsletterSection,
    Paragraphs,
    Share,
} from '@/site/components';
import { safe } from '@/site/lib';
import type { Article, ArticleDetail } from '@/site/types';

export default function LearnShow({
    article,
    related,
}: {
    article: ArticleDetail;
    related: Article[];
}) {
    return (
        <>
            <Inside page="learn" title={article.title}>
                <script
                    type="application/ld+json"
                    dangerouslySetInnerHTML={{
                        __html: JSON.stringify({
                            '@context': 'https://schema.org',
                            '@type': 'Article',
                            headline: article.title,
                            datePublished: article.published_at,
                            author: article.author,
                        }).replaceAll('<', '\\u003c'),
                    }}
                />
                <p>
                    General education only. For individual diagnosis or
                    treatment, consult a qualified healthcare professional.
                </p>
                {safe(article.image) && (
                    <img src={article.image!} alt={article.title} />
                )}
                <Paragraphs text={article.body} />
                <p>
                    By {article.author} · Published {article.published_at} ·
                    Reviewed {article.reviewed_at}
                </p>
                {article.references && (
                    <Paragraphs text={`References\n${article.references}`} />
                )}
                <Link href="/shop">Explore our books</Link>
                <h3>Related reading</h3>
                <ArticleListing articles={related} />
                <Share />
            </Inside>
            <NewsletterSection />
        </>
    );
}
