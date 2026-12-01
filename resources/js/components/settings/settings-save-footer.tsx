import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

export interface ISettingsSaveFooterProps {
    isDirty: boolean;
    processing: boolean;
    recentlySuccessful?: boolean;
    onDiscard?: () => void;
    saveLabel?: string;
    /** Extra buttons before Discard, such as "Remove token". */
    extra?: ReactNode;
    /** Passed to the Save button for tests. */
    saveTestId?: string;
}

/**
 * The bottom of a settings card's form: what changed, then Discard and Save.
 */
export function SettingsSaveFooter({
    isDirty,
    processing,
    recentlySuccessful = false,
    onDiscard,
    saveLabel = 'Save',
    extra,
    saveTestId,
}: ISettingsSaveFooterProps) {
    return (
        <div className="flex flex-wrap items-center gap-2.5 rounded-b-xl border-t bg-muted/40 px-5 py-3 text-[13px] text-muted-foreground max-sm:[&_button]:h-11">
            <p role="status" className="flex flex-1 items-center gap-2">
                {isDirty ? (
                    <>
                        <span
                            aria-hidden
                            className="size-[7px] rounded-full bg-warning"
                        />
                        You have unsaved changes
                    </>
                ) : recentlySuccessful ? (
                    'Saved'
                ) : null}
            </p>
            {extra}
            {onDiscard ? (
                <Button
                    type="button"
                    variant="outline"
                    onClick={onDiscard}
                    disabled={!isDirty || processing}
                >
                    Discard
                </Button>
            ) : null}
            <Button type="submit" disabled={processing} data-test={saveTestId}>
                {processing ? <Spinner /> : null}
                {saveLabel}
            </Button>
        </div>
    );
}
