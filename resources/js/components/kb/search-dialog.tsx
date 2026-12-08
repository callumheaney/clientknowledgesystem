import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { type SearchResult } from '@/types';
import { router } from '@inertiajs/react';
import { Command } from 'cmdk';
import { CornerDownLeft, FileText, Loader2, Search } from 'lucide-react';
import { Fragment, useEffect, useRef, useState } from 'react';

function highlight(text: string, query: string) {
    const terms = query
        .trim()
        .split(/\s+/)
        .filter((t) => t.length > 1)
        .map((t) => t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'));

    if (terms.length === 0) return text;

    const parts = text.split(new RegExp(`(${terms.join('|')})`, 'gi'));

    return parts.map((part, i) =>
        i % 2 === 1 ? (
            <mark key={i} className="kb-mark">
                {part}
            </mark>
        ) : (
            <Fragment key={i}>{part}</Fragment>
        ),
    );
}

export function SearchDialog({ open, onOpenChange }: { open: boolean; onOpenChange: (open: boolean) => void }) {
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<SearchResult[]>([]);
    const [loading, setLoading] = useState(false);
    const controller = useRef<AbortController | null>(null);

    useEffect(() => {
        if (!open) {
            setQuery('');
            setResults([]);
        }
    }, [open]);

    useEffect(() => {
        const q = query.trim();

        if (q.length < 2) {
            setResults([]);
            setLoading(false);
            return;
        }

        setLoading(true);
        const timer = window.setTimeout(async () => {
            controller.current?.abort();
            controller.current = new AbortController();

            try {
                const response = await fetch(`/search?q=${encodeURIComponent(q)}`, {
                    headers: { Accept: 'application/json' },
                    signal: controller.current.signal,
                });
                const data = await response.json();
                setResults(data.results ?? []);
            } catch {
                // aborted or offline
            } finally {
                setLoading(false);
            }
        }, 150);

        return () => window.clearTimeout(timer);
    }, [query]);

    const go = (url: string) => {
        onOpenChange(false);
        router.visit(url);
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="top-[12vh] max-w-xl translate-y-0 gap-0 overflow-hidden p-0 [&>button]:hidden">
                <DialogTitle className="sr-only">Search guides</DialogTitle>
                <Command shouldFilter={false} label="Search guides" className="flex flex-col">
                    <div className="flex items-center gap-3 border-b px-4">
                        {loading ? (
                            <Loader2 className="text-muted-foreground size-4 animate-spin" />
                        ) : (
                            <Search className="text-muted-foreground size-4" />
                        )}
                        <Command.Input
                            value={query}
                            onValueChange={setQuery}
                            autoFocus
                            placeholder="Search guides…"
                            className="placeholder:text-muted-foreground h-14 flex-1 bg-transparent text-base outline-none"
                        />
                        <kbd className="text-muted-foreground rounded border px-1.5 py-0.5 text-[0.7rem]">Esc</kbd>
                    </div>
                    <Command.List className="max-h-[60vh] overflow-y-auto p-2">
                        {query.trim().length >= 2 && !loading && (
                            <Command.Empty className="text-muted-foreground px-3 py-10 text-center text-sm">
                                No guides found for “{query}”.
                            </Command.Empty>
                        )}
                        {query.trim().length < 2 && (
                            <div className="text-muted-foreground px-3 py-10 text-center text-sm">
                                Type to search every guide in your knowledge base.
                            </div>
                        )}
                        {results.map((result) => (
                            <Command.Item
                                key={result.id}
                                value={String(result.id)}
                                onSelect={() => go(result.url)}
                                className="data-[selected=true]:bg-accent group flex cursor-pointer gap-3 rounded-lg px-3 py-2.5"
                            >
                                <FileText className="text-muted-foreground mt-0.5 size-4 shrink-0" />
                                <div className="min-w-0 flex-1">
                                    <div className="text-muted-foreground text-xs">{result.collection}</div>
                                    <div className="text-foreground truncate font-medium">{highlight(result.title, query)}</div>
                                    <div className="text-muted-foreground line-clamp-2 text-sm">{highlight(result.excerpt, query)}</div>
                                </div>
                                <CornerDownLeft className="text-muted-foreground mt-1 hidden size-4 shrink-0 group-data-[selected=true]:block" />
                            </Command.Item>
                        ))}
                    </Command.List>
                </Command>
            </DialogContent>
        </Dialog>
    );
}
