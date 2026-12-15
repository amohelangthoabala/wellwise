import { router, usePage } from '@inertiajs/react';
import { Bell, BellOff } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';

type State =
    | 'loading'
    | 'unsupported'
    | 'install-first'
    | 'blocked'
    | 'off'
    | 'on';

/** The VAPID key arrives base64url-encoded; the browser wants raw bytes. */
function keyBytes(base64: string): Uint8Array<ArrayBuffer> {
    const padded = (base64 + '='.repeat((4 - (base64.length % 4)) % 4))
        .replace(/-/g, '+')
        .replace(/_/g, '/');
    const raw = atob(padded);
    const bytes = new Uint8Array(new ArrayBuffer(raw.length));

    for (let i = 0; i < raw.length; i++) {
        bytes[i] = raw.charCodeAt(i);
    }

    return bytes;
}

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

async function send(method: 'POST' | 'DELETE', body: unknown) {
    const response = await fetch('/admin/push-subscriptions', {
        method,
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        body: JSON.stringify(body),
    });

    if (!response.ok) {
        throw new Error(`The server answered ${response.status}`);
    }
}

/** iPhones only allow web notifications once the site is added to the home screen. */
function needsInstall() {
    const iOS = /iPad|iPhone|iPod/.test(navigator.userAgent);
    const standalone =
        window.matchMedia('(display-mode: standalone)').matches ||
        (navigator as Navigator & { standalone?: boolean }).standalone === true;

    return iOS && !standalone;
}

/** Turns push notifications for new emails on or off for this device. */
export function PushToggle() {
    const { vapidPublicKey } = usePage().props;
    const [state, setState] = useState<State>('loading');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        const supported =
            'serviceWorker' in navigator &&
            'PushManager' in window &&
            'Notification' in window;

        if (!supported || !vapidPublicKey) {
            setState(needsInstall() ? 'install-first' : 'unsupported');

            return;
        }

        if (Notification.permission === 'denied') {
            setState('blocked');

            return;
        }

        navigator.serviceWorker
            .register('/sw.js')
            .then((registration) => registration.pushManager.getSubscription())
            .then((subscription) => setState(subscription ? 'on' : 'off'))
            .catch(() => setState('unsupported'));
    }, [vapidPublicKey]);

    const turnOn = async () => {
        setBusy(true);
        setError(null);

        try {
            if ((await Notification.requestPermission()) !== 'granted') {
                setState('blocked');

                return;
            }

            const registration = await navigator.serviceWorker.ready;
            const subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: keyBytes(vapidPublicKey ?? ''),
            });
            const encodings = (
                PushManager as unknown as {
                    supportedContentEncodings?: string[];
                }
            ).supportedContentEncodings;

            await send('POST', {
                ...subscription.toJSON(),
                contentEncoding: encodings?.includes('aes128gcm')
                    ? 'aes128gcm'
                    : 'aesgcm',
            });
            setState('on');
        } catch (e) {
            setError(
                `Could not turn notifications on. ${e instanceof Error ? e.message : ''}`,
            );
        } finally {
            setBusy(false);
        }
    };

    const turnOff = async () => {
        setBusy(true);
        setError(null);

        try {
            const registration = await navigator.serviceWorker.ready;
            const subscription =
                await registration.pushManager.getSubscription();

            if (subscription) {
                await send('DELETE', { endpoint: subscription.endpoint });
                await subscription.unsubscribe();
            }

            setState('off');
        } catch (e) {
            setError(
                `Could not turn notifications off. ${e instanceof Error ? e.message : ''}`,
            );
        } finally {
            setBusy(false);
        }
    };

    if (state === 'loading') {
        return null;
    }

    return (
        <div className="grid gap-1 text-sm">
            {state === 'on' && (
                <div className="flex flex-wrap items-center gap-2">
                    <span className="flex items-center gap-1.5 text-muted-foreground">
                        <Bell className="size-4" />
                        Notifications are on for this device
                    </span>
                    <Button
                        size="sm"
                        variant="ghost"
                        disabled={busy}
                        onClick={() =>
                            router.post(
                                '/admin/push-subscriptions/test',
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        Send a test
                    </Button>
                    <Button
                        size="sm"
                        variant="ghost"
                        disabled={busy}
                        onClick={turnOff}
                    >
                        Turn off
                    </Button>
                </div>
            )}
            {state === 'off' && (
                <Button
                    size="sm"
                    variant="outline"
                    disabled={busy}
                    onClick={turnOn}
                    className="justify-self-start"
                >
                    <Bell />
                    Notify me of new emails on this device
                </Button>
            )}
            {state === 'blocked' && (
                <span className="flex items-center gap-1.5 text-muted-foreground">
                    <BellOff className="size-4" />
                    Notifications are blocked for this site. Allow them in the
                    browser's site settings, then reload.
                </span>
            )}
            {state === 'install-first' && (
                <span className="flex items-center gap-1.5 text-muted-foreground">
                    <BellOff className="size-4" />
                    For notifications on iPhone, tap Share, then “Add to Home
                    Screen”, and open WellWise from there.
                </span>
            )}
            {state === 'unsupported' && (
                <span className="flex items-center gap-1.5 text-muted-foreground">
                    <BellOff className="size-4" />
                    This browser cannot show notifications from the site.
                </span>
            )}
            {error && <span className="text-red-600">{error}</span>}
        </div>
    );
}
