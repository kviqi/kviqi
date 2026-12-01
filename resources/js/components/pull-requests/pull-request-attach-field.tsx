import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';

export interface IPullRequestAttachFieldProps {
    inputId: string;
    url: string;
    error: string | undefined;
    isAttaching: boolean;
    onUrlChange(url: string): void;
    onAttach(): void;
}

/**
 * A URL field plus Attach button. It sits inside the task sheet's form, so it
 * is plain text (no native URL validation) and Enter never submits the sheet.
 */
export function PullRequestAttachField({
    inputId,
    url,
    error,
    isAttaching,
    onUrlChange,
    onAttach,
}: IPullRequestAttachFieldProps) {
    return (
        <div className="flex items-center gap-2">
            <label htmlFor={inputId} className="sr-only">
                Pull request URL
            </label>
            <Input
                id={inputId}
                type="text"
                inputMode="url"
                autoComplete="off"
                value={url}
                onChange={(event) => onUrlChange(event.target.value)}
                onKeyDown={(event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        onAttach();
                    }
                }}
                placeholder="https://github.com/owner/repo/pull/123"
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? `${inputId}-error` : undefined}
                className="h-8 rounded-[7px] text-[13px]"
            />
            <Button
                type="button"
                size="sm"
                variant="outline"
                disabled={isAttaching || url.trim() === ''}
                onClick={onAttach}
            >
                {isAttaching ? <Spinner /> : null}
                Attach
            </Button>
        </div>
    );
}
