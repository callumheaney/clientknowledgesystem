import { cn } from '@/lib/utils';
import { ChevronDown } from 'lucide-react';
import * as React from 'react';

export function NativeSelect({ className, children, ...props }: React.ComponentProps<'select'>) {
    return (
        <div className={cn('relative', className)}>
            <select
                className="border-input bg-background focus-visible:ring-ring flex h-10 w-full appearance-none rounded-md border px-3 py-2 pr-9 text-sm focus-visible:ring-2 focus-visible:outline-none disabled:opacity-50"
                {...props}
            >
                {children}
            </select>
            <ChevronDown className="text-muted-foreground pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2" />
        </div>
    );
}
