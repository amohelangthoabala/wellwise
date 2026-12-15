import { BuyBox, Inside, ProductGrid } from '@/site/components';
import type { Product } from '@/site/types';

export default function ShopShow({
    product,
    editions,
    related,
}: {
    product: Product;
    editions: Product[];
    related: Product[];
}) {
    const title = `${product.title} • ${product.format}`;

    return (
        <Inside page="shop" title={title}>
            <script
                type="application/ld+json"
                dangerouslySetInnerHTML={{
                    __html: JSON.stringify({
                        '@context': 'https://schema.org',
                        '@type': ['Product', 'Book'],
                        name: product.title,
                        author: { '@type': 'Person', name: 'Kabelo Hlopho' },
                        bookFormat: product.digital
                            ? 'https://schema.org/EBook'
                            : 'https://schema.org/Paperback',
                        offers: {
                            '@type': 'Offer',
                            price: product.price,
                            priceCurrency: 'ZAR',
                            availabilityStarts: product.available,
                        },
                    }).replaceAll('<', '\\u003c'),
                }}
            />
            <BuyBox product={product} editions={editions} />
            <h2>Related resources</h2>
            <ProductGrid products={related} />
        </Inside>
    );
}
