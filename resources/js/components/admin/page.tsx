import { cn } from '@/lib/utils';
import { type ReactNode } from 'react';

export function PageHeader({ title, description, actions }: { title: string; description?: ReactNode; actions?: ReactNode }) {
    return (
        <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>
                {description && <p className="text-muted-foreground mt-1 text-sm">{description}</p>}
            </div>
            {actions && <div className="flex items-center gap-2">{actions}</div>}
        </div>
    );
}

export function PageBody({ children, className }: { children: ReactNode; className?: string }) {
    return <div className={cn('mx-auto w-full max-w-6xl p-4 md:p-8', className)}>{children}</div>;
}

export function Panel({
    title,
    description,
    children,
    className,
    actions,
}: {
    title?: ReactNode;
    description?: ReactNode;
    children: ReactNode;
    className?: string;
    actions?: ReactNode;
}) {
    return (
        <section className={cn('bg-card rounded-xl border', className)}>
            {(title || actions) && (
                <div className="flex items-start justify-between gap-4 border-b px-5 py-4">
                    <div>
                        {title && <h2 className="font-semibold">{title}</h2>}
                        {description && <p className="text-muted-foreground mt-0.5 text-sm">{description}</p>}
                    </div>
                    {actions}
                </div>
            )}
            <div className="p-5">{children}</div>
        </section>
    );
}

export function StatusBadge({ status }: { status: string }) {
    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium',
                status === 'published'
                    ? 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300'
                    : 'bg-neutral-100 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300',
            )}
        >
            <span className={cn('size-1.5 rounded-full', status === 'published' ? 'bg-green-600' : 'bg-neutral-400')} />
            {status === 'published' ? 'Published' : 'Draft'}
        </span>
    );
}

export function EmptyState({ children }: { children: ReactNode }) {
    return <div className="text-muted-foreground rounded-xl border border-dashed p-10 text-center text-sm">{children}</div>;
}

const relative = new Intl.RelativeTimeFormat(undefined, { numeric: 'auto' });

export function timeAgo(iso?: string | null): string {
    if (!iso) return 'never';
    const seconds = (new Date(iso).getTime() - Date.now()) / 1000;
    const steps: [number, Intl.RelativeTimeFormatUnit][] = [
        [60, 'second'],
        [60, 'minute'],
        [24, 'hour'],
        [7, 'day'],
        [4.35, 'week'],
        [12, 'month'],
        [Infinity, 'year'],
    ];
    let value = seconds;
    for (const [size, unit] of steps) {
        if (Math.abs(value) < size) return relative.format(Math.round(value), unit);
        value /= size;
    }
    return '';
}
