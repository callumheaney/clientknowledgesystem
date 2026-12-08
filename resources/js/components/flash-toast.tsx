import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { CheckCircle2, X } from 'lucide-react';
import { useEffect, useState } from 'react';

export function FlashToast() {
    const { flash } = usePage<SharedData>().props;
    const [message, setMessage] = useState<string | null>(null);

    useEffect(() => {
        if (!flash.success) return;

        setMessage(flash.success);
        const timer = window.setTimeout(() => setMessage(null), 4000);

        return () => window.clearTimeout(timer);
    }, [flash.success, flash]);

    if (!message) return null;

    return (
        <div className="animate-in fade-in slide-in-from-bottom-2 fixed right-4 bottom-4 z-[60] flex max-w-sm items-start gap-3 rounded-lg border bg-white p-4 text-sm shadow-lg dark:bg-neutral-900">
            <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-green-600" />
            <p className="flex-1">{message}</p>
            <button type="button" onClick={() => setMessage(null)} className="text-muted-foreground hover:text-foreground" aria-label="Dismiss">
                <X className="size-4" />
            </button>
        </div>
    );
}
