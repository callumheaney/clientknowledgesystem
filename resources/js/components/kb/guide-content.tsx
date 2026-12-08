import { router } from '@inertiajs/react';
import { X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

/**
 * Server-rendered guide HTML. Adds behaviour for tabs, copy buttons, internal links and
 * click-to-zoom images.
 */
export function GuideContent({ html }: { html: string }) {
    const ref = useRef<HTMLDivElement>(null);
    const [zoomed, setZoomed] = useState<{ src: string; alt: string } | null>(null);

    useEffect(() => {
        if (!zoomed) return;
        const onKey = (event: KeyboardEvent) => event.key === 'Escape' && setZoomed(null);
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, [zoomed]);

    useEffect(() => {
        const root = ref.current;
        if (!root) return;

        const onClick = (event: MouseEvent) => {
            const target = event.target as HTMLElement;

            const tab = target.closest<HTMLButtonElement>('.kb-tab');
            if (tab) {
                const tabs = tab.closest('.kb-tabs');
                const index = tab.dataset.tab;
                tabs?.querySelectorAll(':scope > .kb-tab-list > .kb-tab').forEach((el) => el.toggleAttribute('data-active', el === tab));
                tabs
                    ?.querySelectorAll<HTMLElement>(':scope > .kb-tab-panel')
                    .forEach((el) => el.toggleAttribute('data-active', el.dataset.panel === index));
                return;
            }

            const copy = target.closest<HTMLButtonElement>('[data-copy-code]');
            if (copy) {
                const code = copy.closest('.kb-code')?.querySelector('pre')?.innerText ?? '';
                navigator.clipboard?.writeText(code).then(() => {
                    copy.textContent = 'Copied';
                    window.setTimeout(() => (copy.textContent = 'Copy'), 1500);
                });
                return;
            }

            const image = target.closest<HTMLImageElement>('img');
            if (image && !image.closest('a')) {
                setZoomed({ src: image.currentSrc || image.src, alt: image.alt });
                return;
            }

            // Keep in-app links inside the SPA.
            const link = target.closest<HTMLAnchorElement>('a[href^="/"]');
            if (link && !event.metaKey && !event.ctrlKey && !event.shiftKey && link.target !== '_blank') {
                event.preventDefault();
                router.visit(link.getAttribute('href')!);
            }
        };

        root.addEventListener('click', onClick);

        return () => root.removeEventListener('click', onClick);
    }, [html]);

    useEffect(() => {
        if (window.location.hash) {
            document.getElementById(decodeURIComponent(window.location.hash.slice(1)))?.scrollIntoView();
        }
    }, [html]);

    return (
        <>
            <div ref={ref} className="kb-prose" dangerouslySetInnerHTML={{ __html: html }} />
            {zoomed && (
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-label={zoomed.alt || 'Image'}
                    onClick={() => setZoomed(null)}
                    className="fixed inset-0 z-50 flex cursor-zoom-out items-center justify-center bg-black/80 p-4 backdrop-blur-sm md:p-10"
                >
                    <button
                        type="button"
                        onClick={() => setZoomed(null)}
                        className="absolute top-4 right-4 rounded-full bg-white/10 p-2 text-white hover:bg-white/20"
                        aria-label="Close"
                    >
                        <X className="size-5" />
                    </button>
                    <figure className="flex max-h-full max-w-full flex-col items-center gap-3">
                        <img src={zoomed.src} alt={zoomed.alt} className="max-h-[85vh] max-w-full rounded-lg object-contain shadow-2xl" />
                        {zoomed.alt && <figcaption className="text-sm text-white/80">{zoomed.alt}</figcaption>}
                    </figure>
                </div>
            )}
        </>
    );
}
