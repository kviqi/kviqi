import { Paperclip, X } from 'lucide-react';
import { useRef } from 'react';
import { COMPOSER_TOOL_BUTTON_CLASS } from '@/components/task-comments/composer-box';
import { formatFileSize } from '@/lib/project-files';

export interface ICommentFileAttachProps {
    file: File | null;
    onChange(file: File | null): void;
}

/** The paperclip in a comment's toolbar, and the picked file as a chip to take off again. */
export function CommentFileAttach({ file, onChange }: ICommentFileAttachProps) {
    const input = useRef<HTMLInputElement>(null);

    return (
        <>
            <button
                type="button"
                aria-label="Attach a file"
                title="Attach a file"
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
                <span className="inline-flex max-w-56 items-center gap-1.5 rounded-md bg-muted py-0.5 pr-0.5 pl-2 text-[12.5px]">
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
