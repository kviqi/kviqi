import { Hash, Link2, Sparkles, Tag, Trash2 } from 'lucide-react';
import { TaskSelectionBarActions } from '@/components/containers/task-selection-bar-actions';
import { TaskSelectionBarMenu } from '@/components/containers/task-selection-bar-menu';
import { copyTaskLinks } from '@/components/containers/task-selection-more-menu';
import type { ITaskSelectionPhoneBarProps } from '@/components/containers/task-selection-phone-bar';
import { TaskSelectionSheetRow } from '@/components/containers/task-selection-phone-buttons';
import { TaskSelectionPointsItems } from '@/components/containers/task-selection-points-submenu';
import { TaskSelectionTagItems } from '@/components/containers/task-selection-tags-submenu';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { plural } from '@/lib/plural';

export interface ITaskSelectionPhoneSheetProps extends ITaskSelectionPhoneBarProps {
    open: boolean;
    onOpenChange(open: boolean): void;
}

/**
 * The phone's "N tasks" sheet: the bar's changes as rows, then what the
 * bar keeps under More, Ask an agent, and Delete.
 */
export function TaskSelectionPhoneSheet({
    open,
    onOpenChange,
    onAskAgent,
    ...actionProps
}: ITaskSelectionPhoneSheetProps) {
    const { container, tasks, actions, onDelete } = actionProps;
    const count = plural(tasks.length, 'task');
    const closeThen = (action: () => void) => (): void => {
        onOpenChange(false);
        action();
    };

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent
                side="bottom"
                className="max-h-[85svh] gap-0 overflow-y-auto rounded-t-2xl px-2 pb-[max(1rem,env(safe-area-inset-bottom))]"
            >
                <SheetHeader className="px-3 pt-4 pb-2">
                    <SheetTitle className="text-lg">{count}</SheetTitle>
                    <SheetDescription className="sr-only">
                        Change the selected tasks all at once.
                    </SheetDescription>
                </SheetHeader>
                <TaskSelectionBarActions variant="row" {...actionProps} />
                <TaskSelectionBarMenu
                    variant="row"
                    icon={Tag}
                    label="Tags"
                    contentClassName="max-h-72 w-60 overflow-y-auto"
                >
                    <TaskSelectionTagItems
                        containerPublicId={container.public_id}
                        tasks={tasks}
                        onToggle={actions.setTag}
                    />
                </TaskSelectionBarMenu>
                <TaskSelectionBarMenu
                    variant="row"
                    icon={Hash}
                    label="Points"
                    contentClassName="max-h-72 w-40 overflow-y-auto"
                >
                    <TaskSelectionPointsItems
                        tasks={tasks}
                        onSelect={actions.setPoints}
                    />
                </TaskSelectionBarMenu>
                <TaskSelectionSheetRow
                    icon={Link2}
                    label="Copy links"
                    onClick={closeThen(() => copyTaskLinks(tasks))}
                />
                <TaskSelectionSheetRow
                    icon={Sparkles}
                    label="Ask an agent"
                    isPrimary
                    onClick={closeThen(onAskAgent)}
                />
                <TaskSelectionSheetRow
                    icon={Trash2}
                    label={`Delete ${count}`}
                    onClick={closeThen(onDelete)}
                    className="text-destructive [&_svg]:text-destructive"
                />
            </SheetContent>
        </Sheet>
    );
}
