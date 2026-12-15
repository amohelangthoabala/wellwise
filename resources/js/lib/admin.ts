import type { Tone } from '@/types/admin';

export const money = (currency: string, amount: number | string) =>
    `${currency} ${Number(amount).toLocaleString('en-GB', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

export const date = (iso: string | null) =>
    iso
        ? new Date(iso).toLocaleString('en-GB', {
              dateStyle: 'medium',
              timeStyle: 'short',
          })
        : '—';

/** Colour for each status value used across the admin. */
export const statusTone: Record<string, Tone> = {
    awaiting_payment: 'warning',
    payment_submitted: 'info',
    paid: 'success',
    expired: 'neutral',
    cancelled: 'neutral',
    refunded: 'neutral',
    submitted: 'info',
    verified: 'success',
    rejected: 'danger',
    unfulfilled: 'warning',
    ready: 'info',
    dispatched: 'info',
    collected: 'success',
    delivered: 'success',
    draft: 'neutral',
    published: 'success',
    archived: 'neutral',
    applied: 'info',
    waitlisted: 'warning',
    approved: 'success',
    declined: 'neutral',
    pending: 'warning',
    waived: 'success',
    not_required: 'neutral',
    new: 'info',
    in_progress: 'warning',
    quoted: 'info',
    won: 'success',
    closed: 'neutral',
    live: 'success',
    scheduled: 'info',
    ended: 'neutral',
    used_up: 'neutral',
    off: 'neutral',
    queued: 'warning',
    sent: 'success',
    failed: 'danger',
    bounced: 'danger',
    complained: 'warning',
    inbox: 'info',
    spam: 'warning',
    default: 'neutral',
};

export const fileSize = (bytes: number) =>
    bytes >= 1048576
        ? `${(bytes / 1048576).toFixed(1)} MB`
        : `${Math.max(1, Math.round(bytes / 1024))} KB`;

export const textareaClass =
    'min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none';

const day = (ymd: string) =>
    new Date(`${ymd}T12:00:00`).toLocaleDateString('en-GB', {
        dateStyle: 'medium',
    });

/** A plain-words range of whole days, either end optional. */
export const dayRange = (from: string | null, to: string | null) => {
    if (from && to) {
        return `${day(from)} – ${day(to)}`;
    }

    if (from) {
        return `From ${day(from)}`;
    }

    if (to) {
        return `Until ${day(to)}`;
    }

    return 'Any time';
};

/** Today's emails show the time; older ones the date, like a mail app. */
export const shortDate = (iso: string | null) => {
    if (!iso) {
        return '';
    }

    const d = new Date(iso);
    const now = new Date();

    if (d.toDateString() === now.toDateString()) {
        return d.toLocaleTimeString('en-GB', {
            hour: '2-digit',
            minute: '2-digit',
        });
    }

    return d.toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'short',
        ...(d.getFullYear() === now.getFullYear() ? {} : { year: 'numeric' }),
    });
};
