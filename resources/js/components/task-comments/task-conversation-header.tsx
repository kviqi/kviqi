import { SegmentedControl } from '@/components/segmented-control';
import type { TTaskConversationFilter } from '@/lib/task-conversation';

export interface ITaskConversationHeaderProps {
    headingId: string;
    filter: TTaskConversationFilter;
    commentsCount: number;
    runsCount: number;
    onFilterChange(filter: TTaskConversationFilter): void;
}

/** "Conversation", and whether to show everything, comments or agent runs. */
export function TaskConversationHeader({
    headingId,
    filter,
    commentsCount,
    runsCount,
    onFilterChange,
}: ITaskConversationHeaderProps) {
    return (
        <div className="flex flex-wrap items-center gap-x-2.5 gap-y-2 px-4 pt-3 pb-2 sm:px-5">
            <h3
                id={headingId}
                className="mr-auto text-[15px] font-bold text-foreground"
            >
                Conversation
            </h3>
            <SegmentedControl
                aria-label="Show"
                value={filter}
                onChange={onFilterChange}
                size="sm"
                options={[
                    { value: 'all', label: 'All' },
                    {
                        value: 'comments',
                        label:
                            commentsCount > 0
                                ? `Comments ${commentsCount}`
                                : 'Comments',
                    },
                    {
                        value: 'runs',
                        label:
                            runsCount > 0
                                ? `Agent runs ${runsCount}`
                                : 'Agent runs',
                    },
                ]}
            />
        </div>
    );
}
