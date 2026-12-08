import { KbIcon } from '@/components/kb/kb-icon';
import { cn } from '@/lib/utils';
import { type NavCollection, type NavGuide } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { ChevronRight, House } from 'lucide-react';
import { useState } from 'react';

function containsUrl(guide: NavGuide, url: string): boolean {
    return guide.url === url || guide.children.some((child) => containsUrl(child, url));
}

function GuideLink({ guide, depth, currentUrl, onNavigate }: { guide: NavGuide; depth: number; currentUrl: string; onNavigate?: () => void }) {
    const active = guide.url === currentUrl;
    const hasChildren = guide.children.length > 0;
    const [open, setOpen] = useState(() => containsUrl(guide, currentUrl));

    return (
        <li>
            <div
                className={cn(
                    'group flex items-center rounded-md text-[0.9rem] transition-colors',
                    active ? 'bg-kb-soft text-kb font-medium' : 'text-foreground/75 hover:bg-accent hover:text-foreground',
                )}
            >
                <Link
                    href={guide.url}
                    prefetch
                    onClick={onNavigate}
                    className="flex min-w-0 flex-1 items-start gap-2 py-1.5 pr-1"
                    style={{ paddingLeft: `${0.75 + depth * 0.85}rem` }}
                    aria-current={active ? 'page' : undefined}
                    title={guide.title}
                >
                    {guide.icon && <KbIcon name={guide.icon} className="mt-[0.2rem] size-4 shrink-0 opacity-70" fallback={false} />}
                    <span className="line-clamp-2 leading-snug">{guide.title}</span>
                </Link>
                {hasChildren && (
                    <button
                        type="button"
                        onClick={() => setOpen((v) => !v)}
                        className="text-muted-foreground hover:text-foreground mr-1 rounded p-1"
                        aria-label={open ? 'Collapse' : 'Expand'}
                        aria-expanded={open}
                    >
                        <ChevronRight className={cn('size-3.5 transition-transform', open && 'rotate-90')} />
                    </button>
                )}
            </div>
            {hasChildren && open && (
                <ul className="border-border mt-0.5 ml-[1.1rem] space-y-0.5 border-l pl-0" style={{ marginLeft: `${1.1 + depth * 0.85}rem` }}>
                    {guide.children.map((child) => (
                        <GuideLink key={child.id} guide={child} depth={0} currentUrl={currentUrl} onNavigate={onNavigate} />
                    ))}
                </ul>
            )}
        </li>
    );
}

export function SidebarNav({ navigation, onNavigate }: { navigation: NavCollection[]; onNavigate?: () => void }) {
    const { url } = usePage();
    const currentUrl = url.split('?')[0].split('#')[0];

    return (
        <nav className="space-y-6 text-sm" aria-label="Guides">
            <ul>
                <li>
                    <Link
                        href="/"
                        onClick={onNavigate}
                        className={cn(
                            'flex items-center gap-2 rounded-md px-3 py-1.5 text-[0.9rem] transition-colors',
                            currentUrl === '/' ? 'bg-kb-soft text-kb font-medium' : 'text-foreground/75 hover:bg-accent hover:text-foreground',
                        )}
                    >
                        <House className="size-4 opacity-70" />
                        Home
                    </Link>
                </li>
            </ul>

            {navigation.map((collection) => (
                <div key={collection.id}>
                    <div className="text-foreground mb-1.5 flex items-center gap-2 px-3 text-xs font-semibold tracking-wide uppercase">
                        <KbIcon name={collection.icon} className="text-muted-foreground size-3.5" fallback={false} />
                        {collection.title}
                    </div>
                    <ul className="space-y-0.5">
                        {collection.guides.map((guide) => (
                            <GuideLink key={guide.id} guide={guide} depth={0} currentUrl={currentUrl} onNavigate={onNavigate} />
                        ))}
                    </ul>
                </div>
            ))}

            {navigation.length === 0 && <p className="text-muted-foreground px-3">No guides have been published yet.</p>}
        </nav>
    );
}
