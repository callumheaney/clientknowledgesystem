import { GuideContent } from '@/components/kb/guide-content';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { ACCEPTED_IMAGES, imagesFrom, uploadImage } from '@/lib/upload-image';
import { cn } from '@/lib/utils';
import {
    Bold,
    Code2,
    Columns2,
    Eye,
    Heading2,
    Heading3,
    ImagePlus,
    Italic,
    Link2,
    List,
    ListOrdered,
    Loader2,
    PencilLine,
    Plus,
    Quote,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

type Mode = 'write' | 'split' | 'preview';

const BLOCKS: { label: string; group: string; snippet: string }[] = [
    { group: 'Hints', label: 'Info hint', snippet: '{% hint style="info" %}\nHelpful information.\n{% endhint %}' },
    { group: 'Hints', label: 'Success hint', snippet: '{% hint style="success" %}\nGood to know.\n{% endhint %}' },
    { group: 'Hints', label: 'Warning hint', snippet: '{% hint style="warning" %}\nBe careful.\n{% endhint %}' },
    { group: 'Hints', label: 'Danger hint', snippet: '{% hint style="danger" %}\nThis can’t be undone.\n{% endhint %}' },
    {
        group: 'Layout',
        label: 'Stepper',
        snippet:
            '{% stepper %}\n{% step %}\n### First step\nWhat to do first.\n{% endstep %}\n{% step %}\n### Second step\nWhat to do next.\n{% endstep %}\n{% endstepper %}',
    },
    {
        group: 'Layout',
        label: 'Tabs',
        snippet:
            '{% tabs %}\n{% tab title="Windows" %}\nSteps for Windows.\n{% endtab %}\n{% tab title="Mac" %}\nSteps for Mac.\n{% endtab %}\n{% endtabs %}',
    },
    { group: 'Layout', label: 'Table', snippet: '| Column | Column |\n|---|---|\n| Cell | Cell |' },
    { group: 'Media', label: 'Image', snippet: '![Description](https://)' },
    { group: 'Media', label: 'Video / link embed', snippet: '{% embed url="https://www.youtube.com/watch?v=" %}' },
    { group: 'Media', label: 'Code block', snippet: '```bash title="Terminal"\n\n```' },
];

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

export function MarkdownEditor({ value, onChange, onSave }: { value: string; onChange: (value: string) => void; onSave?: () => void }) {
    const textarea = useRef<HTMLTextAreaElement>(null);
    const [mode, setMode] = useState<Mode>('split');
    const [html, setHtml] = useState('');
    const [loading, setLoading] = useState(false);
    const [uploading, setUploading] = useState(0);
    const [uploadError, setUploadError] = useState<string | null>(null);
    const fileInput = useRef<HTMLInputElement>(null);

    useEffect(() => {
        if (mode === 'write') return;

        setLoading(true);
        const controller = new AbortController();
        const timer = window.setTimeout(async () => {
            try {
                const response = await fetch(route('admin.guides.preview'), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': xsrfToken() },
                    body: JSON.stringify({ content: value }),
                    signal: controller.signal,
                });
                const data = await response.json();
                setHtml(data.html ?? '');
            } catch {
                // ignore aborted requests
            } finally {
                setLoading(false);
            }
        }, 350);

        return () => {
            controller.abort();
            window.clearTimeout(timer);
        };
    }, [value, mode]);

    const replaceSelection = (transform: (selected: string) => { text: string; select?: [number, number] }) => {
        const el = textarea.current;
        if (!el) return;

        const { selectionStart: start, selectionEnd: end } = el;
        const selected = value.slice(start, end);
        const { text, select } = transform(selected);
        const next = value.slice(0, start) + text + value.slice(end);
        onChange(next);

        requestAnimationFrame(() => {
            el.focus();
            if (select) el.setSelectionRange(start + select[0], start + select[1]);
            else el.setSelectionRange(start + text.length, start + text.length);
        });
    };

    const wrap = (before: string, after = before, placeholder = 'text') =>
        replaceSelection((s) => {
            const inner = s || placeholder;
            return { text: before + inner + after, select: [before.length, before.length + inner.length] };
        });

    const linePrefix = (prefix: string) =>
        replaceSelection((s) => ({
            text: (s || 'Item')
                .split('\n')
                .map((line, i) => (prefix === '1. ' ? `${i + 1}. ` : prefix) + line)
                .join('\n'),
        }));

    const insertBlock = (snippet: string) =>
        replaceSelection(() => {
            const el = textarea.current!;
            const before = value.slice(0, el.selectionStart);
            const lead = before === '' || before.endsWith('\n\n') ? '' : before.endsWith('\n') ? '\n' : '\n\n';
            return { text: `${lead}${snippet}\n` };
        });

    // Upload images and insert their Markdown where the cursor is, one per line.
    const insertImages = async (files: File[]) => {
        if (files.length === 0) return;
        setUploadError(null);
        setUploading((n) => n + files.length);

        const tags: string[] = [];
        for (const file of files) {
            try {
                tags.push((await uploadImage(file)).markdown);
            } catch (error) {
                setUploadError((error as Error).message);
            } finally {
                setUploading((n) => n - 1);
            }
        }

        if (tags.length > 0) insertBlock(tags.join('\n\n'));
    };

    const onPaste = (event: React.ClipboardEvent<HTMLTextAreaElement>) => {
        const files = imagesFrom(event.clipboardData?.files);
        if (files.length > 0) {
            event.preventDefault();
            insertImages(files);
        }
    };

    const onDrop = (event: React.DragEvent<HTMLTextAreaElement>) => {
        const files = imagesFrom(event.dataTransfer?.files);
        if (files.length > 0) {
            event.preventDefault();
            insertImages(files);
        }
    };

    const onKeyDown = (event: React.KeyboardEvent<HTMLTextAreaElement>) => {
        const mod = event.metaKey || event.ctrlKey;
        if (mod && event.key === 'b') {
            event.preventDefault();
            wrap('**');
        } else if (mod && event.key === 'i') {
            event.preventDefault();
            wrap('_');
        } else if (mod && event.key === 'k') {
            event.preventDefault();
            replaceSelection((s) => ({ text: `[${s || 'link text'}](https://)`, select: [s ? s.length + 3 : 12, s ? s.length + 11 : 20] }));
        } else if (mod && event.key === 's') {
            event.preventDefault();
            onSave?.();
        } else if (event.key === 'Tab') {
            event.preventDefault();
            replaceSelection(() => ({ text: '    ' }));
        }
    };

    const tools = [
        { icon: Heading2, label: 'Heading 2', run: () => linePrefix('## ') },
        { icon: Heading3, label: 'Heading 3', run: () => linePrefix('### ') },
        { icon: Bold, label: 'Bold (Ctrl B)', run: () => wrap('**') },
        { icon: Italic, label: 'Italic (Ctrl I)', run: () => wrap('_') },
        { icon: Link2, label: 'Link (Ctrl K)', run: () => replaceSelection((s) => ({ text: `[${s || 'link text'}](https://)` })) },
        { icon: Code2, label: 'Inline code', run: () => wrap('`', '`', 'code') },
        { icon: List, label: 'Bulleted list', run: () => linePrefix('- ') },
        { icon: ListOrdered, label: 'Numbered list', run: () => linePrefix('1. ') },
        { icon: Quote, label: 'Quote', run: () => linePrefix('> ') },
        { icon: ImagePlus, label: 'Upload image (or paste / drop one)', run: () => fileInput.current?.click() },
    ];

    const groups = [...new Set(BLOCKS.map((b) => b.group))];

    return (
        <div className="bg-card flex min-h-[32rem] flex-col overflow-hidden rounded-xl border">
            <div className="flex flex-wrap items-center gap-0.5 border-b px-2 py-1.5">
                {tools.map((tool) => (
                    <button
                        key={tool.label}
                        type="button"
                        onClick={tool.run}
                        title={tool.label}
                        aria-label={tool.label}
                        className="text-muted-foreground hover:bg-accent hover:text-foreground rounded-md p-1.5"
                    >
                        <tool.icon className="size-4" />
                    </button>
                ))}
                <input
                    ref={fileInput}
                    type="file"
                    accept={ACCEPTED_IMAGES}
                    multiple
                    className="sr-only"
                    aria-label="Upload image"
                    onChange={(e) => {
                        insertImages(imagesFrom(e.target.files));
                        e.target.value = '';
                    }}
                />
                {uploading > 0 && (
                    <span className="text-muted-foreground flex items-center gap-1 px-1 text-xs">
                        <Loader2 className="size-3.5 animate-spin" /> Uploading…
                    </span>
                )}
                {uploadError && (
                    <button type="button" onClick={() => setUploadError(null)} className="px-1 text-xs text-red-600" title="Dismiss">
                        {uploadError}
                    </button>
                )}
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button variant="ghost" size="sm" className="h-8 gap-1 px-2 text-xs">
                            <Plus className="size-3.5" /> Block
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="start" className="w-52">
                        {groups.map((group, i) => (
                            <div key={group}>
                                {i > 0 && <DropdownMenuSeparator />}
                                <DropdownMenuLabel className="text-muted-foreground text-xs font-normal">{group}</DropdownMenuLabel>
                                {BLOCKS.filter((b) => b.group === group).map((block) => (
                                    <DropdownMenuItem key={block.label} onClick={() => insertBlock(block.snippet)}>
                                        {block.label}
                                    </DropdownMenuItem>
                                ))}
                            </div>
                        ))}
                    </DropdownMenuContent>
                </DropdownMenu>

                <div className="bg-muted ml-auto flex rounded-md p-0.5">
                    {(
                        [
                            ['write', PencilLine, 'Write'],
                            ['split', Columns2, 'Split'],
                            ['preview', Eye, 'Preview'],
                        ] as const
                    ).map(([m, Icon, label]) => (
                        <button
                            key={m}
                            type="button"
                            onClick={() => setMode(m)}
                            className={cn(
                                'flex items-center gap-1.5 rounded px-2 py-1 text-xs font-medium',
                                mode === m ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground',
                                m === 'split' && 'hidden lg:flex',
                            )}
                        >
                            <Icon className="size-3.5" /> {label}
                        </button>
                    ))}
                </div>
            </div>

            <div className={cn('grid flex-1', mode === 'split' && 'lg:grid-cols-2')}>
                {mode !== 'preview' && (
                    <textarea
                        ref={textarea}
                        value={value}
                        onChange={(e) => onChange(e.target.value)}
                        onKeyDown={onKeyDown}
                        onPaste={onPaste}
                        onDrop={onDrop}
                        spellCheck
                        placeholder={'Write your guide in Markdown…\n\n## A section heading\n\n1. First step\n2. Second step'}
                        className={cn(
                            'min-h-[30rem] w-full resize-none bg-transparent p-5 font-mono text-[0.85rem] leading-relaxed outline-none',
                            mode === 'split' && 'lg:border-r',
                        )}
                    />
                )}
                {mode !== 'write' && (
                    <div className="relative max-h-[75vh] min-h-[30rem] overflow-y-auto p-6">
                        {loading && <Loader2 className="text-muted-foreground absolute top-3 right-3 size-4 animate-spin" />}
                        {value.trim() === '' ? (
                            <p className="text-muted-foreground text-sm">Nothing to preview yet.</p>
                        ) : (
                            <GuideContent html={html} />
                        )}
                    </div>
                )}
            </div>
        </div>
    );
}
