import { BrandLogo } from '@/components/brand-logo';
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { type ReactNode } from 'react';

export default function AuthLayout({
    children,
    title,
    description,
    cardClassName = '',
}: {
    children: ReactNode;
    title?: string;
    description?: ReactNode;
    cardClassName?: string;
}) {
    const { name } = usePage<SharedData>().props;

    return (
        <div className="bg-muted/40 flex min-h-svh flex-col items-center justify-center p-6">
            <div className="w-full max-w-sm">
                <div className="mb-7 flex flex-col items-center gap-2.5">
                    <BrandLogo className="h-11" />
                    <span className="text-muted-foreground text-xs font-medium tracking-[0.18em] uppercase">{name}</span>
                </div>
                <div className={`bg-card rounded-2xl border p-8 shadow-sm ${cardClassName}`}>
                    {title && (
                        <div className="mb-6 space-y-1.5 text-center">
                            <h1 className="text-xl font-semibold tracking-tight">{title}</h1>
                            {description && <p className="text-muted-foreground text-sm">{description}</p>}
                        </div>
                    )}
                    {children}
                </div>
            </div>
        </div>
    );
}
