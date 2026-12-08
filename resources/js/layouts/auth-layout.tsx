import AppLogoIcon from '@/components/app-logo-icon';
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
                <div className="mb-6 flex items-center justify-center gap-2 font-semibold">
                    <span className="bg-primary text-primary-foreground grid size-8 place-items-center rounded-lg">
                        <AppLogoIcon className="size-4.5" />
                    </span>
                    {name}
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
