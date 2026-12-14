const GENERIC_IMAGE_NAME = /^(image|blob)(\.[a-z0-9]+)?$/i;

const MIME_TO_EXTENSION: Record<string, string> = {
    'image/avif': 'avif',
    'image/bmp': 'bmp',
    'image/gif': 'gif',
    'image/jpeg': 'jpg',
    'image/png': 'png',
    'image/svg+xml': 'svg',
    'image/webp': 'webp',
};

export interface IClipboardImageFilesOptions {
    /**
     * When false (default, for editable fields), ignore clipboard images that
     * arrive alongside both plain text and HTML (such as spreadsheet cells or
     * rich-text selections that bundle a bitmap preview).
     */
    allowWithRichText?: boolean;
    /** Override the timestamp used when naming unnamed screenshots. */
    now?: Date;
}

/**
 * Extracts pasted image files from a clipboard payload, giving unnamed or
 * generic browser screenshots (`image.png`) a timestamped filename.
 */
export function clipboardImageFiles(
    data: DataTransfer | null,
    options: IClipboardImageFilesOptions = {},
): File[] {
    if (data === null) {
        return [];
    }

    const { allowWithRichText = false, now = new Date() } = options;

    if (
        !allowWithRichText &&
        data.getData('text/plain').trim() !== '' &&
        data.getData('text/html').trim() !== ''
    ) {
        return [];
    }

    const rawImages = extractRawImageFiles(data);

    if (rawImages.length === 0) {
        return [];
    }

    return rawImages.map((file, index) =>
        normalizePastedImageFile(file, now, index),
    );
}

/** Whether a paste event originated inside an editable input or contenteditable. */
export function isEditableTarget(target: EventTarget | null): boolean {
    if (!(target instanceof HTMLElement)) {
        return false;
    }

    const tag = target.tagName;

    return (
        tag === 'INPUT' ||
        tag === 'TEXTAREA' ||
        tag === 'SELECT' ||
        target.isContentEditable
    );
}

function extractRawImageFiles(data: DataTransfer): File[] {
    const fromItems: File[] = [];

    for (const item of [...(data.items ?? [])]) {
        if (item.kind !== 'file' || !item.type.startsWith('image/')) {
            continue;
        }

        const file = item.getAsFile();

        if (file !== null) {
            fromItems.push(file);
        }
    }

    if (fromItems.length > 0) {
        return fromItems;
    }

    return [...(data.files ?? [])].filter((file) =>
        file.type.startsWith('image/'),
    );
}

function normalizePastedImageFile(file: File, now: Date, index: number): File {
    const trimmedName = file.name.trim();

    if (trimmedName !== '' && !GENERIC_IMAGE_NAME.test(trimmedName)) {
        return file;
    }

    const extension = extensionForImageMime(file.type);
    const suffix = index > 0 ? `-${index + 1}` : '';
    const name = `screenshot-${formatTimestamp(now)}${suffix}.${extension}`;

    return new File([file], name, {
        type: file.type || 'image/png',
        lastModified: file.lastModified || now.getTime(),
    });
}

function extensionForImageMime(mimeType: string): string {
    const normalized = mimeType.toLowerCase().split(';')[0]?.trim() ?? '';

    if (normalized in MIME_TO_EXTENSION) {
        return MIME_TO_EXTENSION[normalized];
    }

    const subtype = normalized.split('/')[1]?.replace(/[^a-z0-9]/g, '');

    return subtype || 'png';
}

function formatTimestamp(date: Date): string {
    const pad = (value: number): string => String(value).padStart(2, '0');

    return [
        date.getFullYear(),
        pad(date.getMonth() + 1),
        pad(date.getDate()),
        pad(date.getHours()),
        pad(date.getMinutes()),
        pad(date.getSeconds()),
    ].join('-');
}
