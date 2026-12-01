import { ChevronRight } from 'lucide-react';
import { useState } from 'react';
import type { TContainerTaskData } from '@/components/containers/types';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { Separator } from '@/components/ui/separator';
import { cn } from '@/lib/utils';

export interface ITaskSheetReadonlyDetailsProps {
    task: TContainerTaskData;
}

export function TaskSheetReadonlyDetails({
    task,
}: ITaskSheetReadonlyDetailsProps) {
    const [isOpen, setIsOpen] = useState(false);

    return (
        <Collapsible open={isOpen} onOpenChange={setIsOpen}>
            <CollapsibleTrigger className="-ml-2 flex items-center gap-1.5 rounded-[7px] px-2 py-1 text-left text-[13px] font-semibold text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">
                <ChevronRight
                    className={cn(
                        'size-3.5 shrink-0 transition-transform',
                        isOpen ? 'rotate-90' : '',
                    )}
                />
                More details
            </CollapsibleTrigger>
            <CollapsibleContent>
                <div className="mt-2 space-y-3 text-[13px]">
                    <div className="grid gap-x-7 gap-y-2.5 sm:grid-cols-2">
                        <DetailItem label="Task ID" value={task.public_id} />
                        <DetailItem
                            label="Sort order"
                            value={String(task.sort_order)}
                        />
                        <DetailItem
                            label="Main container"
                            value={task.main_container.name}
                        />
                        <DetailItem
                            label="Viewed in"
                            value={task.viewed_container.name}
                        />
                        <DetailItem
                            label="Main status"
                            value={task.main_status.name}
                        />
                        <DetailItem
                            label="Viewed status"
                            value={task.viewed_status.name}
                        />
                        <DetailItem
                            label="Placement"
                            value={
                                task.is_main_container
                                    ? 'Main container'
                                    : 'Secondary placement'
                            }
                        />
                        <DetailItem
                            label="Subtask"
                            value={
                                task.is_subtask
                                    ? (task.parent?.title ?? 'Yes')
                                    : 'No'
                            }
                        />
                        <DetailItem
                            label="Assignees"
                            value={
                                task.assignees.length > 0
                                    ? task.assignees
                                          .map((assignee) => assignee.name)
                                          .join(', ')
                                    : 'None'
                            }
                        />
                        <DetailItem
                            label="Stakeholders"
                            value={
                                task.stakeholders.length > 0
                                    ? task.stakeholders
                                          .map(
                                              (stakeholder) => stakeholder.name,
                                          )
                                          .join(', ')
                                    : 'None'
                            }
                        />
                    </div>

                    <Separator />

                    <div className="grid gap-x-7 gap-y-2.5 sm:grid-cols-2">
                        <DetailItem
                            label="Created"
                            value={new Date(task.created_at).toLocaleString()}
                        />
                        <DetailItem
                            label="Updated"
                            value={new Date(task.updated_at).toLocaleString()}
                        />
                    </div>
                </div>
            </CollapsibleContent>
        </Collapsible>
    );
}

interface IDetailItemProps {
    label: string;
    value: string;
}

function DetailItem({ label, value }: IDetailItemProps) {
    return (
        <div>
            <p className="text-xs text-muted-foreground">{label}</p>
            <p className="text-foreground/80">{value}</p>
        </div>
    );
}
