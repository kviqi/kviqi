import { Paperclip, X } from 'lucide-react';
import { useEffect, useMemo, useRef } from 'react';
import { COMPOSER_TOOL_BUTTON_CLASS } from '@/components/task-comments/composer-box';
import { formatFileSize } from '@/lib/project-files';

export interface ICommentFileAttachProps {
    file: File | null;
    onChange(file: File | null): void;
}

/** The paperclip in a comment's toolbar, and the picked file as a chip to take off again. */
export function CommentFileAttach({ file, onChange }: ICommentFileAttachProps) {
    const input = useRef<HTMLInputElement>(null);
    const previewUrl = useMemo(
        () =>
            file !== null && file.type.startsWith('image/')
                ? URL.createObjectURL(file)
                : null,
        [file],
    );

    useEffect(() => {
        if (previewUrl === null) {
            return;
        }

        return () => URL.revokeObjectURL(previewUrl);
    }, [previewUrl]);

    return (
        <>
            <button
                type="button"
                aria-label="Attach a file"
                title="Attach a file or paste a screenshot"
                onClick={() => input.current?.click()}
                className={COMPOSER_TOOL_BUTTON_CLASS}
            >
                <Paperclip className="size-4" aria-hidden />
            </button>
            <input
                ref={input}
                type="file"
                className="hidden"
                onChange={(event) => {
                    onChange(event.target.files?.[0] ?? null);
                    event.target.value = '';
                }}
            />
            {file ? (
                <span className="inline-flex max-w-60 items-center gap-1.5 rounded-md bg-muted py-0.5 pr-0.5 pl-1.5 text-[12.5px]">
                    {previewUrl ? (
                        <img
                            src={previewUrl}
                            alt=""
                            className="size-5 shrink-0 rounded object-cover"
                        />
                    ) : null}
                    <span className="min-w-0 truncate font-medium">
                        {file.name}
                    </span>
                    <span className="shrink-0 text-muted-foreground">
                        {formatFileSize(file.size)}
                    </span>
                    <button
                        type="button"
                        aria-label={`Remove ${file.name}`}
                        onClick={() => onChange(null)}
                        className="inline-flex size-6 items-center justify-center rounded text-muted-foreground hover:bg-background hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none pointer-coarse:size-11"
                    >
                        <X className="size-3.5" aria-hidden />
                    </button>
                </span>
            ) : null}
        </>
    );
}
