import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import { BookOpen, Share2 } from 'lucide-react';
import { Fragment, useState } from 'react';
import type { ReactNode } from 'react';
import {
    dateTime,
    intro,
    longDate,
    pages,
    safe,
    useMoney,
    useSite,
} from './lib';
import type { PageKey } from './lib';
import type { Article, EventSummary, Flash, Product } from './types';

/**
 * Text written in the admin, shown as it was typed: a blank line starts a new
 * paragraph and a single line break stays a line break. One paragraph renders
 * exactly as the plain <p> did before.
 */
export function Paragraphs({ text }: { text: string }) {
    return text
        .trim()
        .split(/\n\s*\n/)
        .map((paragraph, i) => (
            <p key={i}>
                {paragraph
                    .trim()
                    .split('\n')
                    .map((line, j) => (
                        <Fragment key={j}>
                            {j > 0 && <br />}
                            {line}
                        </Fragment>
                    ))}
            </p>
        ));
}

const BOOK_COVER = '/images/my-first-period.jpg';
const LOGO = '/images/wellwise-logo.jpg';

export function SiteHead({
    title,
    description,
}: {
    title?: string;
    description?: string;
}) {
    return (
        <Head title={title}>
            <meta name="description" content={description ?? intro} />
        </Head>
    );
}

/** Inner page frame: breadcrumb, heading and optional editable intro from the admin. */
export function Inside({
    page,
    title,
    intro: text,
    children,
}: {
    page: PageKey;
    title?: string;
    intro?: string | null;
    children: ReactNode;
}) {
    const heading = title ?? pages[page];

    return (
        <section className="inside">
            <SiteHead title={heading} description={`${heading} • ${intro}`} />
            <div className="crumb">
                <Link href="/">Home</Link> / {heading}
            </div>
            <h1>{heading}</h1>
            {text && <Paragraphs text={text} />}
            {children}
        </section>
    );
}

export function Brand() {
    const custom = safe(useSite().settings.logo);

    return (
        <Link
            href="/"
            className={custom ? 'site-logo' : 'site-logo original-logo'}
        >
            <img
                src={custom ?? LOGO}
                alt="WellWise — Health. Empowerment. Advocacy."
            />
        </Link>
    );
}

export function Share() {
    return (
        <button
            type="button"
            className="link"
            onClick={() => {
                if (navigator.share) {
                    navigator.share({ url: location.href }).catch(() => {});
                } else {
                    prompt('Copy link', location.href);
                }
            }}
        >
            <Share2 size={18} /> Share
        </button>
    );
}

/** Product artwork: uploaded photos, the supplied book cover, or a placeholder. */
export function Art({ product }: { product: Product }) {
    const [index, setIndex] = useState(0);
    const images = product.images;

    if (!images.length && ['paperback', 'ebook'].includes(product.slug)) {
        return (
            <div className={'book-cover ' + (product.digital ? 'blue' : '')}>
                <img
                    src={BOOK_COVER}
                    alt={`My First Period — A girl’s guide to feeling prepared by Kabelo Hlopho, ${product.format}`}
                />
            </div>
        );
    }

    if (images.length) {
        return (
            <div>
                <img
                    src={images[index].url}
                    alt={
                        images[index].alt ??
                        `${product.title} ${product.format ?? ''}`
                    }
                />
                {images.length > 1 &&
                    images.map((_, i) => (
                        <button
                            type="button"
                            key={i}
                            onClick={() => setIndex(i)}
                        >
                            Photo {i + 1}
                        </button>
                    ))}
            </div>
        );
    }

    return (
        <div className={'placeholder ' + (product.digital ? 'blue' : '')}>
            <BookOpen size={70} strokeWidth={1.15} />
            <small>
                Official {product.digital ? 'PDF' : 'book'} cover forthcoming
            </small>
        </div>
    );
}

export function ProductGrid({ products }: { products: Product[] }) {
    const money = useMoney();

    if (!products.length) {
        return <p>No matching resources.</p>;
    }

    return (
        <div className="gridbox">
            {products.map((p) => (
                <article key={p.slug}>
                    <Link href={`/shop/${p.slug}`}>
                        <Art product={p} />
                        <h3>{p.title}</h3>
                        {p.format} · {money(p.price)}
                    </Link>
                </article>
            ))}
        </div>
    );
}

export function EventListing({ events }: { events: EventSummary[] }) {
    if (!events.length) {
        return (
            <p>
                No upcoming dates published. Join the newsletter for
                announcements.
            </p>
        );
    }

    return (
        <div className="gridbox">
            {events.map((e) => (
                <Link key={e.slug} href={`/events/${e.slug}`}>
                    {safe(e.image) && <img src={e.image!} alt={e.title} />}
                    <h3>{e.title}</h3>
                    {e.starts_at && dateTime(e.starts_at)}
                </Link>
            ))}
        </div>
    );
}

export function ArticleListing({ articles }: { articles: Article[] }) {
    if (!articles.length) {
        return <p>No published articles in this selection.</p>;
    }

    return (
        <div className="gridbox">
            {articles.map((a) => (
                <Link key={a.slug} href={`/learn/${a.slug}`}>
                    {safe(a.image) && <img src={a.image!} alt={a.title} />}
                    <h3>{a.title}</h3>
                    {a.category}
                </Link>
            ))}
        </div>
    );
}

export function Filters({
    query,
    onQuery,
    category,
    onCategory,
    options,
}: {
    query: string;
    onQuery: (value: string) => void;
    category?: string;
    onCategory?: (value: string) => void;
    options: string[];
}) {
    return (
        <div className="filters">
            <input
                type="search"
                placeholder="Search WellWise"
                aria-label="Search WellWise"
                value={query}
                onChange={(e) => onQuery(e.target.value)}
            />
            <select
                aria-label="Filter category"
                value={category ?? ''}
                onChange={(e) => onCategory?.(e.target.value)}
            >
                <option value="">All categories</option>
                {options.map((o) => (
                    <option key={o}>{o}</option>
                ))}
            </select>
        </div>
    );
}

/** Matches the original search: title, category, description and format, case-insensitive. */
export function matches(
    text: (string | null | undefined)[],
    query: string,
    category: string,
    itemCategory?: string | null,
) {
    return (
        (!category || category === itemCategory) &&
        text.join(' ').toLowerCase().includes(query.toLowerCase())
    );
}

/** Product detail with edition switcher, quantity and buy buttons. */
export function BuyBox({
    product,
    editions,
}: {
    product: Product;
    editions: Product[];
}) {
    const money = useMoney();
    const { settings } = useSite();
    const [quantity, setQuantity] = useState(1);
    const maxStock = product.stock ?? 0;
    const soldOut = !product.digital && maxStock < 1;

    const status = !product.released
        ? `Available from ${longDate(product.available!)}`
        : soldOut
          ? 'Sold out'
          : product.digital
            ? 'Digital access after payment verification'
            : `${maxStock} in stock`;

    const addToCart = (replace: boolean) =>
        router.post('/cart', {
            product: product.slug,
            quantity: product.digital ? 1 : quantity,
            replace,
        });

    return (
        <div className="split">
            <Art product={product} />
            <div>
                <div className="kicker">WellWise publishing</div>
                <h2>{product.title}</h2>
                <p>{product.description}</p>
                <div className="flex flex-wrap gap-2">
                    {editions.map((e) => (
                        <Link
                            key={e.slug}
                            className={
                                'btn ' +
                                (e.slug === product.slug ? '' : 'outline')
                            }
                            href={`/shop/${e.slug}`}
                        >
                            {e.format} · {money(e.price)}
                        </Link>
                    ))}
                </div>
                <p>
                    {status} ·{' '}
                    {product.digital
                        ? 'No delivery charge'
                        : 'Delivery charged separately'}
                </p>
                {!product.digital && (
                    <label>
                        Quantity
                        <input
                            className="qty"
                            type="number"
                            min={1}
                            max={maxStock}
                            value={quantity}
                            onChange={(e) =>
                                setQuantity(
                                    Math.max(
                                        1,
                                        Math.min(
                                            maxStock,
                                            Math.floor(+e.target.value),
                                        ),
                                    ),
                                )
                            }
                        />
                    </label>
                )}
                <div className="actions">
                    <button
                        type="button"
                        disabled={soldOut}
                        onClick={() => addToCart(false)}
                    >
                        Add to bag
                    </button>
                    <button
                        type="button"
                        className="outline"
                        disabled={
                            !product.released || soldOut || !settings.sales_open
                        }
                        onClick={() => addToCart(true)}
                    >
                        Buy now
                    </button>
                    <Share />
                </div>
                <details>
                    <summary>How will I receive it?</summary>
                    {product.digital
                        ? 'After payment verification, sign in with your purchase email to download your copy from My account.'
                        : 'Select an available courier or collection option at checkout.'}
                </details>
                {product.title === 'My First Period' && (
                    <details>
                        <summary>Who is this guide for?</summary>Girls preparing
                        for a first period and adults looking for a way to start
                        the conversation.
                    </details>
                )}
                {product.faq?.map((item) => (
                    <p key={item}>{item}</p>
                ))}
                {product.reviews?.map((r, i) => (
                    <blockquote key={i}>
                        {r.body}
                        {r.display_name && <footer>— {r.display_name}</footer>}
                    </blockquote>
                ))}
            </div>
        </div>
    );
}

export function ClubTeaser() {
    return (
        <>
            <h2>WellWise Girls Club</h2>
            <p>
                Our social impact initiative brings menstrual health education,
                confidence building and mentorship into schools and communities.
            </p>
            <Link href="/girls-club" className="btn">
                Explore Girls Club
            </Link>
        </>
    );
}

export function PartnerTeaser() {
    return (
        <>
            <h2>Partner with WellWise</h2>
            <p>
                Schools, NGOs, companies, government departments and development
                partners around the world can sponsor distribution, order books
                in bulk or plan a workshop with us.
            </p>
            <Link href="/partnerships" className="btn">
                Partner With Us
            </Link>
        </>
    );
}

export function NewsletterSection() {
    return (
        <section className="tint">
            <div className="split">
                <h2>Better conversations begin with better information.</h2>
                <RequestForm kind="newsletter" />
            </div>
        </section>
    );
}

/* ---------------------------------------------------------------- Forms */

type FormKind =
    | 'newsletter'
    | 'contact'
    | 'volunteer'
    | 'bulk'
    | 'partnership'
    | 'application';

const fields: Record<FormKind, string[]> = {
    newsletter: ['email'],
    contact: ['name', 'email', 'message'],
    volunteer: ['name', 'email', 'country', 'message'],
    bulk: [
        'organisation',
        'name',
        'position',
        'email',
        'phone',
        'country',
        'quantity',
        'beneficiaries',
        'date',
        'requirements',
    ],
    partnership: [
        'organisation',
        'name',
        'email',
        'country',
        'interest',
        'message',
    ],
    application: ['name', 'email', 'assistance', 'message'],
};

const labels: Record<string, string> = {
    name: 'Adult contact name',
    date: 'Required delivery date',
    beneficiaries: 'Intended beneficiaries',
    quantity: 'Estimated quantity',
    message: 'Message (optional)',
    requirements: 'Additional requirements (optional)',
    interest: 'How would you like to work together?',
    guardian:
        'I am an adult applying for myself or a legal guardian consenting to participation and contact.',
    assistance: 'Fee assistance requested',
    consent:
        'I agree to the use of my details for this request under the privacy policy.',
    notes: 'Notes (optional)',
    ship_address: 'Delivery address',
    ship_city: 'City or town',
    ship_postal_code: 'Postal code (optional)',
    reference: 'Payment reference',
    proof: 'Proof of payment (optional, PDF, JPEG or PNG, max 3 MB)',
};

const selects: Record<string, [string, string][]> = {
    interest: [
        ['Request a meeting', 'Request a meeting'],
        ['Submit a proposal', 'Submit a proposal'],
        ['Sponsor a programme', 'Sponsor a programme'],
    ],
    assistance: [
        ['none', 'None'],
        ['partial', 'Partial'],
        ['full', 'Full'],
    ],
};

const inputTypes: Record<string, string> = {
    email: 'email',
    quantity: 'number',
    phone: 'tel',
    date: 'date',
    proof: 'file',
};

const optional = ['requirements', 'notes', 'proof', 'ship_postal_code'];

export function FieldError({ message }: { message?: string }) {
    return message ? (
        <small className="field-error" role="alert">
            {message}
        </small>
    ) : null;
}

export function Field({
    name,
    error,
    required,
}: {
    name: string;
    error?: string;
    required?: boolean;
}) {
    const isRequired =
        required ?? !(optional.includes(name) || name === 'message');
    const label = labels[name] ?? name[0].toUpperCase() + name.slice(1);

    if (['guardian', 'consent'].includes(name)) {
        return (
            <label>
                <input type="checkbox" name={name} value="1" required />
                {label}
                <FieldError message={error} />
            </label>
        );
    }

    return (
        <label>
            {label}
            {selects[name] ? (
                <select name={name} required={isRequired}>
                    {selects[name].map(([value, text]) => (
                        <option key={value} value={value}>
                            {text}
                        </option>
                    ))}
                </select>
            ) : ['message', 'requirements', 'ship_address', 'notes'].includes(
                  name,
              ) ? (
                <textarea name={name} required={isRequired} maxLength={1400} />
            ) : (
                <input
                    name={name}
                    required={isRequired}
                    type={inputTypes[name] ?? 'text'}
                    min={name === 'quantity' ? 1 : undefined}
                    maxLength={name === 'proof' ? undefined : 254}
                    accept={
                        name === 'proof'
                            ? 'image/png,image/jpeg,application/pdf'
                            : undefined
                    }
                />
            )}
            <FieldError message={error} />
        </label>
    );
}

/** A hidden field people never see; bots tend to fill it in, and the server rejects it. */
function Honeypot() {
    return (
        <input
            hidden
            aria-label="Leave blank"
            className="hidden"
            name="website"
            tabIndex={-1}
            autoComplete="off"
        />
    );
}

/** Privacy consent plus the honeypot. */
export function Consent({ error }: { error?: string }) {
    return (
        <>
            <Honeypot />
            <Field name="consent" error={error} />
            <a href="/privacy" target="_blank">
                Read privacy policy
            </a>
        </>
    );
}

export function RequestForm({
    kind,
    event,
}: {
    kind: FormKind;
    event?: string;
}) {
    const { flash } = usePage<{ flash: Flash }>().props;
    const action =
        kind === 'newsletter'
            ? '/newsletter'
            : kind === 'application'
              ? `/events/${event}/apply`
              : `/enquiries/${kind}`;

    return (
        <Form
            action={action}
            method="post"
            resetOnSuccess
            options={{ preserveScroll: true }}
        >
            {({ errors, processing }) => (
                <>
                    {kind !== 'newsletter' && (
                        <p>
                            For adults and guardians. Please leave out
                            children’s names, medical details and financial
                            documents.
                        </p>
                    )}
                    {fields[kind].map((name) => (
                        <Field key={name} name={name} error={errors[name]} />
                    ))}
                    {kind === 'application' && (
                        <Field name="guardian" error={errors.guardian} />
                    )}
                    {kind === 'newsletter' ? (
                        <>
                            <Honeypot />
                            <label>
                                <input
                                    required
                                    type="checkbox"
                                    name="consent"
                                    value="1"
                                />
                                I’m 18 or older and consent to WellWise emails.
                                I can unsubscribe through Contact.
                                <FieldError message={errors.consent} />
                            </label>
                        </>
                    ) : (
                        <Consent error={errors.consent} />
                    )}
                    <button disabled={processing}>
                        {kind === 'bulk'
                            ? 'Request a quotation'
                            : kind === 'newsletter'
                              ? 'Subscribe'
                              : 'Submit request'}
                    </button>
                    <p role="status">
                        {flash.form === kind ? flash.status : ''}
                    </p>
                </>
            )}
        </Form>
    );
}
