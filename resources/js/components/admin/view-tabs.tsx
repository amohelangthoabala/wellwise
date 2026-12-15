import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';
import type { Option } from '@/types/admin';

/** Tabs above an admin table, each a saved filter with an optional count. */
export function ViewTabs({
    label,
    views,
    current,
    href,
}: {
    label: string;
    views: (Option & { count: number | null })[];
    current: string;
    href: (view: string) => string;
}) {
    return (
        <nav className="flex flex-wrap gap-1 border-b" aria-label={label}>
            {views.map((view) => (
                <Link
                    key={view.value}
                    href={href(view.value)}
                    preserveScroll
                    aria-current={current === view.value ? 'page' : undefined}
                    className={cn(
                        '-mb-px border-b-2 px-3 py-2 text-sm',
                        current === view.value
                            ? 'border-foreground font-medium'
                            : 'border-transparent text-muted-foreground hover:text-foreground',
                    )}
                >
                    {view.label}
                    {view.count !== null && (
                        <span className="ml-1.5 rounded-full bg-muted px-1.5 text-xs tabular-nums">
                            {view.count}
                        </span>
                    )}
                </Link>
            ))}
        </nav>
    );
}
