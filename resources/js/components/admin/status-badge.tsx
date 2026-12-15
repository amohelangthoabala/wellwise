import { Badge } from '@/components/ui/badge';
import { statusTone } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { Tone } from '@/types/admin';

const tones: Record<Tone, string> = {
    neutral: 'bg-muted text-muted-foreground',
    info: 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-200',
    warning:
        'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
    success:
        'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
    danger: 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200',
};

export function StatusBadge({
    status,
    label,
    tone,
}: {
    status: string;
    label: string;
    tone?: Tone;
}) {
    return (
        <Badge
            variant="outline"
            className={cn(
                'border-transparent',
                tones[tone ?? statusTone[status] ?? 'neutral'],
            )}
        >
            {label}
        </Badge>
    );
}
