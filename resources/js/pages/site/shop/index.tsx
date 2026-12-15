import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { Filters, Inside, ProductGrid, matches } from '@/site/components';
import type { Product } from '@/site/types';

export default function ShopIndex({ products }: { products: Product[] }) {
    const [query, setQuery] = useState('');
    const [category, setCategory] = useState('');
    const categories = [...new Set(products.map((p) => p.category))];

    return (
        <Inside page="shop">
            <Filters
                query={query}
                onQuery={setQuery}
                category={category}
                onCategory={setCategory}
                options={categories}
            />
            <ProductGrid
                products={products.filter((p) =>
                    matches(
                        [p.title, p.category, p.description, p.format],
                        query,
                        category,
                        p.category,
                    ),
                )}
            />
            <Link className="btn" href="/bulk">
                Request a bulk quotation
            </Link>
        </Inside>
    );
}
