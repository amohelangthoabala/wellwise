import { Link } from '@inertiajs/react';
import {
    BookOpen,
    GraduationCap,
    HeartHandshake,
    UsersRound,
} from 'lucide-react';
import {
    ArticleListing,
    BuyBox,
    ClubTeaser,
    EventListing,
    NewsletterSection,
    PartnerTeaser,
    Paragraphs,
    SiteHead,
} from '@/site/components';
import { defaultWording } from '@/site/defaults';
import { intro, useSite } from '@/site/lib';
import type { Article, EventSummary, Product } from '@/site/types';

const paths = [
    { href: '/shop', label: 'Shop educational resources', Icon: BookOpen },
    {
        href: '/learn',
        label: 'Learn about women’s health',
        Icon: GraduationCap,
    },
    {
        href: '/girls-club',
        label: 'Explore WellWise Girls Club',
        Icon: UsersRound,
    },
    {
        href: '/partnerships',
        label: 'Partner with WellWise',
        Icon: HeartHandshake,
    },
];

export default function Home({
    book,
    editions,
    events,
    articles,
    mission,
}: {
    book: Product | null;
    editions: Product[];
    events: EventSummary[];
    articles: Article[];
    mission: string | null;
}) {
    const headline =
        useSite().settings.headline ||
        'Empowering girls. Educating women. Changing conversations.';
    const sentences = headline.split('. ');

    return (
        <>
            <SiteHead title="Health education for girls and women" />
            <div className="hero">
                <div>
                    <h1>
                        {sentences.map((s, i) => (
                            <span key={i}>
                                {s}
                                {i < sentences.length - 1 ? '.' : ''}{' '}
                            </span>
                        ))}
                    </h1>
                    <p>{intro}</p>
                    <div className="actions">
                        <Link className="btn" href="/shop/paperback">
                            Shop My First Period
                        </Link>
                        <Link className="btn outline" href="/about">
                            Discover WellWise
                        </Link>
                    </div>
                </div>
                <Link className="hero-book" href="/shop/paperback">
                    <img
                        src="/images/my-first-period.jpg"
                        width="827"
                        height="1280"
                        alt="Shop My First Period — A girl’s guide to feeling prepared by Kabelo Hlopho"
                    />
                </Link>
            </div>
            <section className="tint">
                <h2>Explore WellWise</h2>
                <div className="paths">
                    {paths.map(({ href, label, Icon }) => (
                        <Link key={href} href={href}>
                            <Icon size={36} />
                            {label}
                        </Link>
                    ))}
                </div>
            </section>
            {book && (
                <section>
                    <BuyBox product={book} editions={editions} />
                </section>
            )}
            <section className="split">
                <img
                    src="/images/together.svg"
                    alt="Illustration of a woman and girl sharing a hug"
                />
                <div>
                    <h2>Why WellWise exists</h2>
                    <Paragraphs text={mission || defaultWording.home} />
                </div>
            </section>
            <section className="split tint">
                <div>
                    <ClubTeaser />
                </div>
                <div>
                    <PartnerTeaser />
                </div>
            </section>
            <section>
                <h2>Upcoming events and programmes</h2>
                <EventListing events={events} />
                <h2>Latest articles</h2>
                <ArticleListing articles={articles} />
            </section>
            <NewsletterSection />
        </>
    );
}
