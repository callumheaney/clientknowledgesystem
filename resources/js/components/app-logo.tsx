import { BrandLogo, BrandMark } from '@/components/brand-logo';
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';

export default function AppLogo() {
    const { name } = usePage<SharedData>().props;

    return (
        <>
            {/* Collapsed sidebar: just the square mark. */}
            <BrandMark className="hidden size-8 shrink-0 group-data-[collapsible=icon]:block" />
            <div className="flex min-w-0 flex-col items-start gap-0.5 group-data-[collapsible=icon]:hidden">
                <BrandLogo className="h-7" />
                <span className="text-muted-foreground truncate text-[0.7rem] leading-tight">{name} admin</span>
            </div>
        </>
    );
}
