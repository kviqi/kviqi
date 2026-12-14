import { Upload } from 'lucide-react';
import { useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { dragHasFiles } from '@/lib/markdown-file';
import { cn } from '@/lib/utils';

export interface IFileDropZoneProps {
    onFiles(files: File[]): void;
    /** The size limit, when known. */
    maxSizeMb: number | null;
    /** Takes one file at a time, such as a new version. */
    single?: boolean;
    /** A slim one-line zone, for the task sheet. */
    compact?: boolean;
    disabled?: boolean;
    /** Shown under the zone, such as the uploads in progress. */
    children?: ReactNode;
    /** What it does, such as "Upload a new version". */
    label?: string;
    /** Secondary hint next to the label, such as "or drop or paste a screenshot". */
    hint?: string;
}

/** Drop files here, or click to pick them; says the size limit. */
export function FileDropZone({
    onFiles,
    maxSizeMb,
    compact = false,
    single = false,
    disabled = false,
    children,
    label = compact ? 'Attach a file' : 'Drop files here',
    hint = compact ? 'or drop it here' : 'or click to pick them',
}: IFileDropZoneProps) {
    const input = useRef<HTMLInputElement>(null);
    const [isDragging, setIsDragging] = useState(false);

    const take = (list: FileList | null): void => {
        const files = [...(list ?? [])];

        if (files.length > 0) {
            onFiles(single ? files.slice(0, 1) : files);
        }
    };

    return (
        <div className="grid gap-2">
            <button
                type="button"
                disabled={disabled}
                onClick={() => input.current?.click()}
                onDragOver={(event) => {
                    if (dragHasFiles(event.dataTransfer)) {
                        event.preventDefault();
                        setIsDragging(true);
                    }
                }}
                onDragLeave={(event) => {
                    if (
                        !event.currentTarget.contains(
                            event.relatedTarget as Node | null,
                        )
                    ) {
                        setIsDragging(false);
                    }
                }}
                onDrop={(event) => {
                    event.preventDefault();
                    setIsDragging(false);
                    take(event.dataTransfer.files);
                }}
                className={cn(
                    'flex items-center justify-center gap-2 rounded-[10px] border border-dashed text-center text-sm transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:pointer-events-none disabled:opacity-60',
                    compact ? 'min-h-11 px-3 py-2 md:min-h-9' : 'flex-col p-6',
                    isDragging
                        ? 'border-primary bg-primary/5'
                        : 'border-border hover:bg-muted/60',
                )}
            >
                <Upload className="size-4 text-muted-foreground" aria-hidden />
                <span className="font-medium">{label}</span>
                <span className="text-[13px] text-muted-foreground">
                    {hint}
                    {maxSizeMb === null ? '' : ` · up to ${maxSizeMb} MB`}
                </span>
            </button>
            <input
                ref={input}
                type="file"
                multiple={!single}
                className="hidden"
                onChange={(event) => {
                    take(event.target.files);
                    event.target.value = '';
                }}
            />
            {children}
        </div>
    );
}
