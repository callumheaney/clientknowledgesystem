import { cn } from '@/lib/utils';
import { type TocItem } from '@/types';
import { AlignLeft } from 'lucide-react';
import { useEffect, useState } from 'react';

/**
 * "On this page" outline with scroll-spy, like GitBook's right-hand column.
 */
export function TableOfContents({ items }: { items: TocItem[] }) {
    const [activeId, setActiveId] = useState<string | null>(items[0]?.id ?? null);

    useEffect(() => {
        if (items.length === 0) return;

        const onScroll = () => {
            let current: string | null = items[0].id;

            for (const item of items) {
                const el = document.getElementById(item.id);
                if (el && el.getBoundingClientRect().top <= 120) {
                    current = item.id;
                }
            }

            if (window.innerHeight + window.scrollY >= document.body.scrollHeight - 4) {
                current = items[items.length - 1].id;
            }

            setActiveId(current);
        };

        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });

        return () => window.removeEventListener('scroll', onScroll);
    }, [items]);

    if (items.length === 0) return null;

    return (
        <nav aria-label="On this page" className="text-sm">
            <div className="text-foreground mb-3 flex items-center gap-2 font-medium">
                <AlignLeft className="size-4" />
                On this page
            </div>
            <ul className="border-border space-y-1 border-l">
                {items.map((item) => (
                    <li key={item.id}>
                        <a
                            href={`#${item.id}`}
                            className={cn(
                                '-ml-px block border-l py-1 pr-2 transition-colors',
                                item.level === 3 ? 'pl-6' : 'pl-3',
                                activeId === item.id
                                    ? 'border-kb text-kb font-medium'
                                    : 'text-muted-foreground hover:text-foreground border-transparent',
                            )}
                        >
                            {item.text}
                        </a>
                    </li>
                ))}
            </ul>
        </nav>
    );
}
