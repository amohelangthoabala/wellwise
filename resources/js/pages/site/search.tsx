import { Link } from '@inertiajs/react';
import { useState } from 'react';
import {
    ArticleListing,
    EventListing,
    Filters,
    Inside,
    ProductGrid,
    matches,
} from '@/site/components';
import { href, pages } from '@/site/lib';
import type { Article, EventSummary, Product } from '@/site/types';

export default function Search({
    products,
    articles,
    events,
}: {
    products: Product[];
    articles: Article[];
    events: EventSummary[];
}) {
    const [query, setQuery] = useState('');

    return (
        <Inside page="search">
            <Filters query={query} onQuery={setQuery} options={[]} />
            {Object.entries(pages)
                .filter(([, title]) =>
                    title.toLowerCase().includes(query.toLowerCase()),
                )
                .map(([key, title]) => (
                    <p key={key}>
                        <Link href={href(key)}>{title}</Link>
                    </p>
                ))}
            <ProductGrid
                products={products.filter((p) =>
                    matches(
                        [p.title, p.category, p.description, p.format],
                        query,
                        '',
                    ),
                )}
            />
            <ArticleListing
                articles={articles.filter((a) =>
                    matches([a.title, a.category, a.excerpt], query, ''),
                )}
            />
            <EventListing
                events={events.filter((e) =>
                    matches([e.title, e.summary, e.location], query, ''),
                )}
            />
        </Inside>
    );
}
