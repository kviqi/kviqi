import { ArrowRightLeft } from 'lucide-react';
import type { TSidebarContainerData } from '@/components/containers/types';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { containerKindLabel } from '@/lib/container-label';
import { cn } from '@/lib/utils';

export interface ITaskMoveContainerDialogProps {
    open: boolean;
    containers: TSidebarContainerData[];
    currentContainerPublicId: string;
    isMoving: boolean;
    onOpenChange(open: boolean): void;
    onSelect(containerPublicId: string): void;
}

export function TaskMoveContainerDialog({
    open,
    containers,
    currentContainerPublicId,
    isMoving,
    onOpenChange,
    onSelect,
}: ITaskMoveContainerDialogProps) {
    const moveTargets = containers.filter(
        (item) => item.public_id !== currentContainerPublicId,
    );

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                className="z-[70] flex max-h-[min(32rem,85vh)] max-w-md flex-col gap-0 p-0"
                overlayClassName="z-[70]"
            >
                <DialogHeader className="border-b border-border px-6 py-4">
                    <DialogTitle className="flex items-center gap-2 text-base">
                        <ArrowRightLeft className="h-4 w-4 text-muted-foreground" />
                        Move task
                    </DialogTitle>
                    <DialogDescription>
                        Choose the container this task should belong to.
                    </DialogDescription>
                </DialogHeader>

                <div className="min-h-0 flex-1 overflow-y-auto px-2 py-2">
                    {moveTargets.length === 0 ? (
                        <p className="px-4 py-6 text-sm text-muted-foreground">
                            No other containers are available.
                        </p>
                    ) : (
                        <ul className="space-y-1">
                            {moveTargets.map((item) => (
                                <li key={item.public_id}>
                                    <button
                                        type="button"
                                        disabled={isMoving}
                                        onClick={() => onSelect(item.public_id)}
                                        className={cn(
                                            'flex w-full flex-col rounded-md px-4 py-3 text-left transition-colors',
                                            'hover:bg-muted/70 focus-visible:bg-muted/70 focus-visible:outline-none',
                                            'disabled:cursor-not-allowed disabled:opacity-60',
                                        )}
                                    >
                                        <span className="text-sm font-medium text-foreground">
                                            {item.name}
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            {containerKindLabel(item)}
                                            {item.sprint_series !== null
                                                ? ` · ${item.sprint_series.name}`
                                                : ''}
                                        </span>
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                <div className="flex justify-end border-t border-border px-6 py-3">
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={() => onOpenChange(false)}
                        disabled={isMoving}
                    >
                        Cancel
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}
