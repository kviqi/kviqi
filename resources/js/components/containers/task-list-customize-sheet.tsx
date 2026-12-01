import {
    TASK_LIST_COLUMN_KEYS,
    TASK_LIST_COLUMN_LABELS,
} from '@/components/containers/task-list-columns';
import type { TTaskListColumnKey } from '@/components/containers/task-list-columns';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';

export interface ITaskListCustomizeSheetProps {
    open: boolean;
    isColumnVisible(columnKey: TTaskListColumnKey): boolean;
    onOpenChange(open: boolean): void;
    onColumnVisibleChange(
        columnKey: TTaskListColumnKey,
        visible: boolean,
    ): void;
}

export function TaskListCustomizeSheet({
    open,
    isColumnVisible,
    onOpenChange,
    onColumnVisibleChange,
}: ITaskListCustomizeSheetProps) {
    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent side="right" className="w-full sm:max-w-sm">
                <SheetHeader>
                    <SheetTitle>Customize list</SheetTitle>
                    <SheetDescription>
                        Choose which optional columns appear on each task row.
                        Assignee, due date, priority and points are always
                        shown. Your choices are saved in this browser.
                    </SheetDescription>
                </SheetHeader>
                <div className="mt-6 space-y-4">
                    {TASK_LIST_COLUMN_KEYS.map((columnKey) => {
                        const checkboxId = `task-list-column-${columnKey}`;

                        return (
                            <div
                                key={columnKey}
                                className="flex items-center gap-3"
                            >
                                <Checkbox
                                    id={checkboxId}
                                    checked={isColumnVisible(columnKey)}
                                    onCheckedChange={(checked) =>
                                        onColumnVisibleChange(
                                            columnKey,
                                            checked === true,
                                        )
                                    }
                                />
                                <Label
                                    htmlFor={checkboxId}
                                    className="text-sm font-normal"
                                >
                                    {TASK_LIST_COLUMN_LABELS[columnKey]}
                                </Label>
                            </div>
                        );
                    })}
                </div>
            </SheetContent>
        </Sheet>
    );
}
