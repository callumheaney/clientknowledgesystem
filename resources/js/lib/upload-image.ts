export interface UploadedMedia {
    id: number;
    uuid: string;
    filename: string;
    alt?: string | null;
    mime_type: string;
    size: number;
    width?: number | null;
    height?: number | null;
    url: string;
    markdown: string;
    created_at?: string;
}

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

export const ACCEPTED_IMAGES = 'image/png,image/jpeg,image/gif,image/webp';

/** Upload one image to the media library. Throws an Error with a readable message on failure. */
export async function uploadImage(file: File, alt?: string): Promise<UploadedMedia> {
    const body = new FormData();
    body.append('file', file);
    if (alt) body.append('alt', alt);

    const response = await fetch(route('admin.media.store'), {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrfToken() },
        body,
    });

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        const message = data?.errors?.file?.[0] ?? data?.message ?? `Upload failed (${response.status}).`;
        throw new Error(`${file.name}: ${message}`);
    }

    return data.media as UploadedMedia;
}

export function formatBytes(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`;
    return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}

export function imagesFrom(list: FileList | DataTransferItemList | null | undefined): File[] {
    if (!list) return [];
    const files: File[] = [];
    for (const item of Array.from(list as ArrayLike<File | DataTransferItem>)) {
        const file = item instanceof File ? item : item.kind === 'file' ? item.getAsFile() : null;
        if (file && file.type.startsWith('image/')) files.push(file);
    }
    return files;
}
