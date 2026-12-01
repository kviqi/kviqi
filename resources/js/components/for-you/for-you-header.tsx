import { router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { TForYouShow } from '@/components/for-you/for-you-list';
import { SegmentedControl } from '@/components/segmented-control';
import { Button } from '@/components/ui/button';
import { FOR_YOU_VIEWS, isTodoUnread } from '@/lib/for-you';
import type { TForYouData, TForYouView } from '@/lib/for-you';
import { read as markAllRead } from '@/routes/activity';

/** Views that list both todos and updates, where the tray picks between them. */
const MIXED_VIEWS: TForYouView[] = ['everything', 'unread'];

export interface IForYouHeaderProps {
    view: TForYouView;
    data: TForYouData;
    show: TForYouShow;
    onShowChange(show: TForYouShow): void;
    onAddTodo(): void;
}

/** The view's title and what it holds, marking all read, and adding a todo. */
export function ForYouHeader({
    view,
    data,
    show,
    onShowChange,
    onAddTodo,
}: IForYouHeaderProps) {
    const { title, description } = FOR_YOU_VIEWS[view];
    const hasUnread =
        data.needs.some((line) => !line.is_read) ||
        data.updates.some((line) => !line.is_read) ||
        data.todos.some(isTodoUnread);

    return (
        <div className="flex flex-col gap-4">
            <div className="flex flex-wrap items-end justify-between gap-3">
                <div className="flex min-w-0 flex-col gap-0.5">
                    <h1 className="text-2xl font-semibold">{title}</h1>
                    <p className="text-sm text-muted-foreground">
                        {description}
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    {hasUnread ? (
                        <Button
                            variant="outline"
                            className="min-h-11 md:min-h-9"
                            onClick={() =>
                                router.post(
                                    markAllRead.url(),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            Mark all read
                        </Button>
                    ) : null}
                    <Button className="min-h-11 md:min-h-9" onClick={onAddTodo}>
                        <Plus className="size-4" aria-hidden />
                        Add todo
                    </Button>
                </div>
            </div>
            {MIXED_VIEWS.includes(view) ? (
                <SegmentedControl
                    aria-label="Show"
                    value={show}
                    onChange={onShowChange}
                    options={[
                        { value: 'all', label: 'All' },
                        {
                            value: 'todos',
                            label: `Todos ${data.needs.length + data.todos.length}`,
                        },
                        {
                            value: 'updates',
                            label: `Updates ${data.updates.length}`,
                        },
                    ]}
                />
            ) : null}
        </div>
    );
}
