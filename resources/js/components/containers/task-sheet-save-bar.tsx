import type { TTaskSheetField } from '@/components/containers/build-task-update-payload';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

const FIELD_NAMES: Record<TTaskSheetField, string> = {
    containerPublicId: 'the container',
    type: 'the type',
    title: 'the title',
    description: 'the description',
    dueDate: 'the due date',
    statusKey: 'the status',
    timeEstimate: 'the estimate',
    sprintPoints: 'the points',
    priority: 'the priority',
    roi: 'the ROI',
    teamKey: 'the team',
};

/** "You changed the priority and the estimate", or a general line for many. */
function describeChangedFields(fields: TTaskSheetField[]): string {
    const names = fields.map((field) => FIELD_NAMES[field]);

    if (names.length === 0 || names.length > 3) {
        return 'You have unsaved changes';
    }

    if (names.length === 1) {
        return `You changed ${names[0]}`;
    }

    return `You changed ${names.slice(0, -1).join(', ')} and ${names[names.length - 1]}`;
}

export interface ITaskSheetSaveBarProps {
    changedFields: TTaskSheetField[];
    isSaving: boolean;
    canSave: boolean;
    onDiscard(): void;
    onSave(): void;
}

/**
 * Shown under the details only while they have unsaved edits: what changed,
 * Discard and Save. Comments save on their own.
 */
export function TaskSheetSaveBar({
    changedFields,
    isSaving,
    canSave,
    onDiscard,
    onSave,
}: ITaskSheetSaveBarProps) {
    return (
        <div
            role="region"
            aria-label="Unsaved changes"
            className="sticky bottom-0 z-10 flex shrink-0 flex-wrap items-center gap-x-2.5 gap-y-2 border-t border-border bg-messages-highlight px-4 py-3 sm:px-7 @4xl/task:static"
        >
            <span
                aria-hidden
                className="size-2 shrink-0 rounded-full bg-warning"
            />
            <span
                aria-live="polite"
                className="min-w-0 flex-1 text-sm text-foreground/80"
            >
                {describeChangedFields(changedFields)}
            </span>
            <Button
                type="button"
                variant="outline"
                disabled={isSaving}
                onClick={onDiscard}
                className="h-[34px] rounded-lg bg-background px-3.5 pointer-coarse:h-11"
            >
                Discard
            </Button>
            <Button
                type="button"
                disabled={isSaving || !canSave}
                onClick={onSave}
                className="h-[34px] rounded-lg px-4 font-semibold pointer-coarse:h-11"
            >
                {isSaving ? <Spinner /> : null}
                {isSaving ? 'Saving...' : 'Save'}
            </Button>
        </div>
    );
}
