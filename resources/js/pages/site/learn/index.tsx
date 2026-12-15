import { useState } from 'react';
import {
    ArticleListing,
    Filters,
    Inside,
    NewsletterSection,
    matches,
} from '@/site/components';
import type { Article } from '@/site/types';

const topics = [
    'Menstruation',
    'Puberty',
    'Menstrual hygiene',
    'Women’s health',
    'Reproductive health',
    'Body confidence',
    'Personal care',
    'Parenting girls',
    'Frequently asked health questions',
];

export default function LearnIndex({ articles }: { articles: Article[] }) {
    const [query, setQuery] = useState('');
    const [topic, setTopic] = useState('');

    return (
        <>
            <Inside page="learn">
                <p>
                    General education only. For individual diagnosis or
                    treatment, consult a qualified healthcare professional.
                </p>
                <Filters
                    query={query}
                    onQuery={setQuery}
                    category={topic}
                    onCategory={setTopic}
                    options={topics}
                />
                <ArticleListing
                    articles={articles.filter((a) =>
                        matches(
                            [a.title, a.category, a.excerpt],
                            query,
                            topic,
                            a.category,
                        ),
                    )}
                />
            </Inside>
            <NewsletterSection />
        </>
    );
}
