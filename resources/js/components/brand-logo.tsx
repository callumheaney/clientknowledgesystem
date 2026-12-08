import AppLogoIcon from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { useState } from 'react';

/**
 * The provider's logo (AIC Technologies, bundled in public/images/brand; see config/brand.php).
 * The colour logo shows on light backgrounds and the white logo in dark mode.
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

    if (!brand.logo_dark) {
        return (
            <img
                src={brand.logo}
                alt={brand.name}
                onError={() => setFailed(true)}
                className={cn('h-8 w-auto object-contain dark:brightness-0 dark:invert', className)}
            />
        );
    }

    return (
        <>
            <img
                src={brand.logo}
                alt={brand.name}
                onError={() => setFailed(true)}
                className={cn('h-8 w-auto object-contain dark:hidden', className)}
            />
            <img src={brand.logo_dark} alt={brand.name} className={cn('hidden h-8 w-auto object-contain dark:block', className)} />
        </>
    );
}

export function BrandMark({ className }: { className?: string }) {
    const { brand } = usePage<SharedData>().props;

    return brand.mark ? (
        <img src={brand.mark} alt={brand.name} className={cn('size-8 object-contain', className)} />
    ) : (
        <AppLogoIcon className={className} />
    );
}
