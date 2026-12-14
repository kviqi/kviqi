import {
    File as FileIcon,
    FileArchive,
    FileImage,
    FileSpreadsheet,
    FileText,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';

export type TProjectFileData = App.Actions.ProjectFile.Data.ProjectFileData;
type TProjectFileStatus = App.Enums.ProjectFileStatus;

const KB = 1024;
const MB = KB * 1024;

/** Largest image (5 MB) auto-loaded as a thumbnail in task files or comments. */
export const MAX_INLINE_IMAGE_PREVIEW_BYTES = 5 * MB;

/** Whether an image file is small enough to auto-load as an inline thumbnail. */
export function canInlinePreviewImage(
    file: Pick<TProjectFileData, 'preview' | 'preview_url' | 'size'>,
): file is Pick<TProjectFileData, 'preview' | 'size'> & {
    preview: 'image';
    preview_url: string;
} {
    return (
        file.preview === 'image' &&
        file.preview_url !== null &&
        file.size <= MAX_INLINE_IMAGE_PREVIEW_BYTES
    );
}

/** "820 B", "14 KB" or "3.2 MB". */
export function formatFileSize(bytes: number): string {
    if (bytes < KB) {
        return `${bytes} B`;
    }

    if (bytes < MB) {
        return `${Math.round(bytes / KB)} KB`;
    }

    const megabytes = bytes / MB;

    return `${megabytes < 10 ? megabytes.toFixed(1) : Math.round(megabytes)} MB`;
}

/** What kind of file it is, for its icon. */
export type TProjectFileIconKind =
    | 'image'
    | 'document'
    | 'sheet'
    | 'archive'
    | 'other';

/** The icon for each kind of file. */
export const PROJECT_FILE_ICONS: Record<TProjectFileIconKind, LucideIcon> = {
    image: FileImage,
    document: FileText,
    sheet: FileSpreadsheet,
    archive: FileArchive,
    other: FileIcon,
};

/** Spreadsheets and archives, which have no preview but their own icons. */
const SHEET_EXTENSIONS = ['xlsx', 'xls', 'csv', 'ods', 'numbers'];
const ARCHIVE_EXTENSIONS = ['zip', 'gz', 'tar', 'rar', '7z'];

/** What kind of file it is: from its preview when it has one, else from its name. */
export function projectFileIconKind(
    file: Pick<TProjectFileData, 'name' | 'preview'>,
): TProjectFileIconKind {
    if (file.preview === 'image') {
        return 'image';
    }

    if (file.preview !== null) {
        return 'document';
    }

    const extension = file.name.split('.').pop()?.toLowerCase() ?? '';

    if (SHEET_EXTENSIONS.includes(extension)) {
        return 'sheet';
    }

    return ARCHIVE_EXTENSIONS.includes(extension) ? 'archive' : 'other';
}

/** A file's state while kviqi reads it, as a pill; null once it is read. */
export const PROJECT_FILE_STATUS_PILLS: Record<
    TProjectFileStatus,
    { label: string; color: string } | null
> = {
    processing: { label: 'Reading…', color: 'var(--messages-working)' },
    ready: null,
    unreadable: {
        label: 'Can’t read this file yet',
        color: 'var(--muted-foreground)',
    },
    failed: { label: 'Couldn’t read it', color: 'var(--destructive)' },
};

/** Whether a file is over the upload limit. */
export function isOverFileLimit(file: File, maxSizeMb: number): boolean {
    return file.size > maxSizeMb * MB;
}

/** What to say about a file over the upload limit. */
export function overFileLimitText(maxSizeMb: number): string {
    return `Over the ${maxSizeMb} MB limit`;
}

/** How long a read may run before Read again is offered, as the server allows it. */
const STUCK_READING_MINUTES = 10;

/** Whether a file has been "Reading…" so long that its read was probably lost. */
export function isStuckReading(
    file: TProjectFileData,
    now = Date.now(),
): boolean {
    return (
        file.status === 'processing' &&
        now - Date.parse(file.updated_at) > STUCK_READING_MINUTES * 60 * 1000
    );
}

/**
 * Whether the sheet shows the text kviqi read under the preview: for a read
 * Office file, PDF or image, whose preview isn't its text already.
 */
export function showsReadText(file: TProjectFileData): boolean {
    return (
        file.status === 'ready' &&
        (file.reader === 'office' || file.reader === 'ai') &&
        file.preview !== 'text' &&
        file.preview !== 'markdown'
    );
}

/** "Added by Karl for Mia" when an agent saved it for someone, else "Added by Anna", or "Added". */
export function fileAddedByText(
    file: Pick<TProjectFileData, 'uploaded_by' | 'requested_by'>,
): string {
    if (file.uploaded_by === null) {
        return 'Added';
    }

    return file.requested_by
        ? `Added by ${file.uploaded_by.name} for ${file.requested_by.name}`
        : `Added by ${file.uploaded_by.name}`;
}
