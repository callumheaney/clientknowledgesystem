import { EmptyState, PageBody, PageHeader, timeAgo } from '@/components/admin/page';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { ACCEPTED_IMAGES, formatBytes, imagesFrom, uploadImage, type UploadedMedia } from '@/lib/upload-image';
import { cn } from '@/lib/utils';
import { Head, router } from '@inertiajs/react';
import { Check, Copy, ImageUp, Loader2, Trash2 } from 'lucide-react';
import { useRef, useState } from 'react';

export default function MediaIndex({ media }: { media: UploadedMedia[] }) {
    const input = useRef<HTMLInputElement>(null);
    const [dragging, setDragging] = useState(false);
    const [uploading, setUploading] = useState<string[]>([]);
    const [errors, setErrors] = useState<string[]>([]);
    const [copied, setCopied] = useState<string | null>(null);

    const upload = async (files: File[]) => {
        if (files.length === 0) return;
        setErrors([]);
        setUploading(files.map((f) => f.name));

        const failed: string[] = [];
        for (const file of files) {
            try {
                await uploadImage(file);
            } catch (error) {
                failed.push((error as Error).message);
            }
            setUploading((names) => names.filter((n) => n !== file.name));
        }

        setErrors(failed);
        router.reload({ only: ['media'] });
    };

    const copy = (text: string, key: string) => {
        navigator.clipboard?.writeText(text).then(() => {
            setCopied(key);
            window.setTimeout(() => setCopied(null), 1500);
        });
    };

    const destroy = (item: UploadedMedia) => {
        if (window.confirm(`Delete ${item.filename}? Guides that use it will show a broken image.`)) {
            router.delete(route('admin.media.destroy', item.uuid), { preserveScroll: true });
        }
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Media', href: '/admin/media' }]}>
            <Head title="Media" />
            <PageBody>
                <PageHeader
                    title="Media"
                    description="Screenshots and GIFs for guides. Copy an image's Markdown into a guide, or upload straight from the guide editor."
                    actions={
                        <Button onClick={() => input.current?.click()}>
                            <ImageUp /> Upload images
                        </Button>
                    }
                />

                <input
                    ref={input}
                    type="file"
                    name="file"
                    accept={ACCEPTED_IMAGES}
                    multiple
                    className="sr-only"
                    data-testid="media-file-input"
                    onChange={(e) => {
                        upload(imagesFrom(e.target.files));
                        e.target.value = '';
                    }}
                />

                <div
                    onDragOver={(e) => {
                        e.preventDefault();
                        setDragging(true);
                    }}
                    onDragLeave={() => setDragging(false)}
                    onDrop={(e) => {
                        e.preventDefault();
                        setDragging(false);
                        upload(imagesFrom(e.dataTransfer.files));
                    }}
                    onClick={() => input.current?.click()}
                    className={cn(
                        'text-muted-foreground mb-6 flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed p-8 text-center text-sm transition',
                        dragging ? 'border-primary bg-primary/5 text-foreground' : 'hover:bg-muted/50',
                    )}
                >
                    {uploading.length > 0 ? (
                        <>
                            <Loader2 className="size-6 animate-spin" />
                            Uploading {uploading.length} image{uploading.length === 1 ? '' : 's'}…
                        </>
                    ) : (
                        <>
                            <ImageUp className="size-6" />
                            <span>
                                <strong className="text-foreground">Drop images here</strong> or click to choose. PNG, JPEG, GIF or WebP, up to 10 MB.
                            </span>
                        </>
                    )}
                </div>

                {errors.length > 0 && (
                    <div className="mb-6 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-300">
                        {errors.map((e) => (
                            <p key={e}>{e}</p>
                        ))}
                    </div>
                )}

                {media.length === 0 ? (
                    <EmptyState>No images yet.</EmptyState>
                ) : (
                    <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {media.map((item) => (
                            <li key={item.uuid} className="bg-card overflow-hidden rounded-xl border">
                                <a href={item.url} target="_blank" rel="noreferrer" className="bg-muted block aspect-video">
                                    <img src={item.url} alt={item.alt ?? ''} loading="lazy" className="size-full object-contain" />
                                </a>
                                <div className="space-y-2 p-3">
                                    <div className="truncate text-sm font-medium" title={item.filename}>
                                        {item.filename}
                                    </div>
                                    <div className="text-muted-foreground text-xs">
                                        {item.width && item.height ? `${item.width}×${item.height} · ` : ''}
                                        {formatBytes(item.size)} · {timeAgo(item.created_at)}
                                    </div>
                                    <div className="flex gap-1.5">
                                        <Button variant="outline" size="sm" className="flex-1" onClick={() => copy(item.markdown, `md-${item.uuid}`)}>
                                            {copied === `md-${item.uuid}` ? <Check /> : <Copy />} Markdown
                                        </Button>
                                        <Button variant="outline" size="sm" onClick={() => copy(item.url, `url-${item.uuid}`)}>
                                            {copied === `url-${item.uuid}` ? <Check /> : <Copy />} URL
                                        </Button>
                                        <Button variant="ghost" size="sm" onClick={() => destroy(item)} aria-label={`Delete ${item.filename}`}>
                                            <Trash2 />
                                        </Button>
                                    </div>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </PageBody>
        </AppLayout>
    );
}
