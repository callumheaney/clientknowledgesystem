import { BrandLogo } from '@/components/brand-logo';
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';

export default function AppLogo() {
    const { name } = usePage<SharedData>().props;

    return (
        <div className="flex min-w-0 flex-col items-start gap-0.5 overflow-hidden">
            {/* When the sidebar collapses to icons, the button clips the logo to its leading mark. */}
            <BrandLogo className="h-7 max-w-none" />
            <span className="text-muted-foreground truncate text-[0.7rem] leading-tight group-data-[collapsible=icon]:hidden">{name} admin</span>
        </div>
    );
}
