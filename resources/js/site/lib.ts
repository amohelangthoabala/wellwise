import { usePage } from '@inertiajs/react';
import type { SiteShared } from './types';

/** Every public page and its title, in navigation order (the first seven form the main menu). */
export const pages = {
    '': 'Home',
    shop: 'Shop',
    learn: 'Learn',
    'girls-club': 'Girls Club',
    events: 'Events & Programmes',
    partnerships: 'Partnerships',
    about: 'About',
    bulk: 'Bulk orders',
    contact: 'Contact',
    cart: 'Shopping bag',
    checkout: 'Checkout',
    account: 'My account',
    search: 'Search',
    privacy: 'Privacy policy',
    terms: 'Terms and conditions',
    delivery: 'Delivery policy',
    returns: 'Returns policy',
    digital: 'Digital product policy',
} as const;

export type PageKey = keyof typeof pages;

export const nav: PageKey[] = [
    '',
    'shop',
    'learn',
    'girls-club',
    'events',
    'partnerships',
    'about',
];

export const policies: PageKey[] = [
    'privacy',
    'terms',
    'returns',
    'digital',
    'delivery',
];

export const intro =
    'Accessible, reliable health education and thoughtfully designed resources to help girls and women understand their bodies, make informed decisions and navigate every stage of womanhood with confidence.';

export const href = (key: string) => (key ? `/${key}` : '/');

/** Only allow https links that WellWise enters in the admin. */
/** Accepts https links and this site's own paths (uploads under /storage); anything else is dropped. */
export const safe = (url?: string | null) =>
    url && (/^https:\/\//i.test(url) || /^\/(?!\/)/.test(url))
        ? url
        : undefined;

export function useSite(): SiteShared {
    return usePage<{ site: SiteShared }>().props.site;
}

/** Formats a ZAR base price in the shopper's currency, e.g. R185 or M185. */
export function useMoney() {
    const { currency } = useSite().market;

    return (zar: number) =>
        currency.symbol +
        Number((zar * currency.rate).toFixed(2)).toLocaleString('en-ZA');
}

export const longDate = (iso: string) =>
    new Date(iso.length === 10 ? `${iso}T12:00` : iso).toLocaleDateString(
        'en-GB',
        { dateStyle: 'long' },
    );

export const dateTime = (iso: string) =>
    new Date(iso).toLocaleString('en-GB', {
        dateStyle: 'long',
        timeStyle: 'short',
    });
