import AppLogoIcon from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { useState } from 'react';

/**
 * The provider's logo (AIC Technologies by default, see config/brand.php).
 * It's designed for light backgrounds, so in dark mode it's rendered in white.
 */
export function BrandLogo({ className }: { className?: string }) {
    const { brand } = usePage<SharedData>().props;
    const [failed, setFailed] = useState(false);

    if (!brand.logo || failed) {
        return (
            <span className={cn('flex items-center gap-2 font-semibold', className)}>
                <AppLogoIcon className="size-5" />
                {brand.name}
            </span>
        );
    }

    return (
        <img
            src={brand.logo}
            alt={brand.name}
            onError={() => setFailed(true)}
            className={cn('h-8 w-auto object-contain dark:brightness-0 dark:invert', className)}
        />
    );
}
