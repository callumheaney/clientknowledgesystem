import { router } from '@inertiajs/react';
import { useEffect, useRef } from 'react';

/**
 * Server-rendered guide HTML. Adds behaviour for tabs, copy buttons and internal links.
 */
export function GuideContent({ html }: { html: string }) {
    const ref = useRef<HTMLDivElement>(null);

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

    return <div ref={ref} className="kb-prose" dangerouslySetInnerHTML={{ __html: html }} />;
}
