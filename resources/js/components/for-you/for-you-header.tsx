import { router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { SegmentedControl } from '@/components/segmented-control';
import { Button } from '@/components/ui/button';
import { FOR_YOU_VIEWS } from '@/lib/for-you';
import type { TForYouView } from '@/lib/for-you';
import { read as markAllRead } from '@/routes/activity';

/** Whether the inbox shows every row or only new ones. */
export type TForYouShow = 'all' | 'new';

export interface IForYouHeaderProps {
    view: TForYouView;
    totalCount: number;
    newCount: number;
    show: TForYouShow;
    onShowChange(show: TForYouShow): void;
    onAddTodo(): void;
}

/** The list's title and what it holds, All or New, marking all read, and adding a todo. */
export function ForYouHeader({
    view,
    totalCount,
    newCount,
    show,
    onShowChange,
    onAddTodo,
}: IForYouHeaderProps) {
    const { title, description } = FOR_YOU_VIEWS[view];

    return (
        <div className="flex flex-wrap items-end justify-between gap-3">
            <div className="flex min-w-0 flex-col gap-0.5">
                <h1 className="text-2xl font-semibold">{title}</h1>
                <p className="text-sm text-muted-foreground">{description}</p>
            </div>
            <div className="flex flex-wrap items-center gap-2">
                {view === 'inbox' ? (
                    <SegmentedControl
                        aria-label="Show"
                        value={show}
                        onChange={onShowChange}
                        options={[
                            { value: 'all', label: `All ${totalCount}` },
                            { value: 'new', label: `New ${newCount}` },
                        ]}
                    />
                ) : null}
                {view === 'inbox' && newCount > 0 ? (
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
    );
}
