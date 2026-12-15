import { Link, usePage } from '@inertiajs/react';
import {
    Menu,
    MessageCircle,
    Search,
    ShoppingBag,
    UserRound,
    X,
} from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { Brand } from './components';
import { href, nav, pages, policies, safe, useSite } from './lib';

export default function SiteLayout({ children }: { children: ReactNode }) {
    const { settings, cartCount } = useSite();
    const { url } = usePage();
    const [menu, setMenu] = useState(false);
    const [analytics, setAnalytics] = useState(false);
    const path = url.split('?')[0].replace(/^\/|\/$/g, '');

    return (
        <>
            <a className="skip" href="#main">
                Skip to content
            </a>
            <div className="announcement">
                {settings.announcement ??
                    'My First Period — Available from 1 January 2027.'}
            </div>
            <header>
                <Brand />
                <nav className={menu ? 'open' : ''}>
                    {nav.map((key) => (
                        <Link
                            key={key}
                            href={href(key)}
                            aria-current={path === key ? 'page' : undefined}
                            onClick={() => setMenu(false)}
                        >
                            {pages[key]}
                        </Link>
                    ))}
                </nav>
                <div className="tools">
                    <Link href="/search" aria-label="Search">
                        <Search />
                    </Link>
                    <Link href="/account" aria-label="Account">
                        <UserRound />
                    </Link>
                    <Link href="/cart" aria-label={`Shopping bag ${cartCount}`}>
                        <ShoppingBag />
                        {cartCount > 0 && <b>{cartCount}</b>}
                    </Link>
                    <Link className="btn" href="/shop">
                        Shop Now
                    </Link>
                    <button
                        type="button"
                        className="mobile"
                        aria-label="Menu"
                        aria-expanded={menu}
                        onClick={() => setMenu(!menu)}
                    >
                        {menu ? <X /> : <Menu />}
                    </button>
                </div>
            </header>
            <main id="main">{children}</main>
            <footer>
                <div>
                    <Brand />
                    {settings.contact_email && (
                        <a href={`mailto:${settings.contact_email}`}>
                            {settings.contact_email}
                        </a>
                    )}
                    {(['instagram', 'facebook'] as const).map(
                        (key) =>
                            safe(settings[key]) && (
                                <a href={settings[key]} key={key}>
                                    {key}
                                </a>
                            ),
                    )}
                </div>
                <div>
                    {nav.map((key) => (
                        <Link href={href(key)} key={key}>
                            {pages[key]}
                        </Link>
                    ))}
                </div>
                <div>
                    {(['contact', 'bulk', 'account'] as const).map((key) => (
                        <Link href={href(key)} key={key}>
                            {pages[key]}
                        </Link>
                    ))}
                    {/* The staff area has its own template, so this is a full page load. */}
                    <a href="/dashboard">Administration</a>
                    <button
                        type="button"
                        className="link"
                        onClick={() => setAnalytics(!analytics)}
                    >
                        Analytics preferences
                    </button>
                    {analytics && (
                        <div>
                            Allow anonymous shopping activity and campaign
                            measurement?{' '}
                            {(['yes', 'no'] as const).map((choice) => (
                                <button
                                    type="button"
                                    key={choice}
                                    onClick={() => {
                                        localStorage.analytics = choice;
                                        if (choice === 'no') {
                                            localStorage.removeItem('campaign');
                                        }
                                        setAnalytics(false);
                                    }}
                                >
                                    {choice}
                                </button>
                            ))}
                        </div>
                    )}
                </div>
                <div>
                    {policies.map((key) => (
                        <Link href={href(key)} key={key}>
                            {pages[key]}
                        </Link>
                    ))}
                </div>
            </footer>
            {settings.whatsapp && (
                <a
                    className="wa"
                    aria-label="WhatsApp WellWise"
                    href={`https://wa.me/${settings.whatsapp.replace(/\D/g, '')}`}
                >
                    <MessageCircle />
                </a>
            )}
        </>
    );
}
