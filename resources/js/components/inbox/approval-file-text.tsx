import { useState } from 'react';
import { TaskDescriptionView } from '@/components/containers/task-description-view';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

export interface IApprovalFileTextProps {
    name: string;
    text: string;
    className?: string;
}

/** Raw HTML or an HTML comment, which Markdown would hide when it is formatted. */
const HIDDEN_PARTS = /<!--|<\/?[a-z][^>]*>/i;

/** Whether a proposed file has parts its formatted view wouldn't show. */
export function hasHiddenParts(text: string): boolean {
    return HIDDEN_PARTS.test(text);
}

/**
 * A proposed file's text exactly as it would be stored: raw, in monospace,
 * with its spacing kept. A Markdown file can be viewed formatted too.
 */
export function ApprovalFileText({
    name,
    text,
    className,
}: IApprovalFileTextProps) {
    const [isFormatted, setIsFormatted] = useState(false);
    const canFormat = /\.md$/i.test(name);

    return (
        <div className={className}>
            {canFormat ? (
                <div className="mb-1 flex justify-end">
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="h-8 text-xs"
                        aria-pressed={isFormatted}
                        onClick={() => setIsFormatted(!isFormatted)}
                    >
                        {isFormatted ? 'Raw text' : 'Formatted'}
                    </Button>
                </div>
            ) : null}
            {isFormatted && canFormat ? (
                <TaskDescriptionView
                    value={text}
                    className="rounded-lg bg-muted/60 px-3 py-2"
                />
            ) : (
                <pre
                    className={cn(
                        'max-h-96 overflow-auto rounded-lg bg-muted/60 px-3 py-2 font-mono text-[12.5px] leading-relaxed break-words whitespace-pre-wrap',
                    )}
                >
                    {text}
                </pre>
            )}
        </div>
    );
}
