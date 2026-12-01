import { router } from '@inertiajs/react';
import { KanbanSquare, List, Plus } from 'lucide-react';
import { toast } from 'sonner';
import { ContainerSavedViewMenu } from '@/components/containers/container-saved-view-menu';
import { ContainerViewTab } from '@/components/containers/container-view-tab';
import type { TContainerSavedViewData } from '@/components/containers/types';
import type { TContainerView } from '@/hooks/use-container-view';
import { change as changeDefaultView } from '@/routes/containers/default-view';
import { destroy as destroySavedView } from '@/routes/containers/views';

interface IContainerViewTabsProps {
    containerPublicId: string;
    view: string;
    defaultView: TContainerView;
    savedViews: TContainerSavedViewData[];
    filterSummary?: string | null;
    onViewChange(view: string): void;
    onCreate(): void;
    onEdit(view: TContainerSavedViewData): void;
}

export function ContainerViewTabs({
    containerPublicId,
    view,
    defaultView,
    savedViews,
    filterSummary,
    onViewChange,
    onCreate,
    onEdit,
}: IContainerViewTabsProps) {
    const handleMakeDefault = (nextDefault: TContainerView): void => {
        if (nextDefault === defaultView) {
            return;
        }

        router.patch(
            changeDefaultView(containerPublicId),
            { default_view: nextDefault },
            {
                preserveScroll: true,
                preserveState: true,
                only: ['container'],
                onSuccess: () =>
                    toast.success('Default view updated for everyone'),
                onError: () => toast.error('Could not update the default view'),
            },
        );
    };

    const handleDelete = (savedView: TContainerSavedViewData): void => {
        router.delete(
            destroySavedView({
                container: containerPublicId,
                view: savedView.public_id,
            }),
            {
                preserveScroll: true,
                onSuccess: () => {
                    if (view === savedView.public_id) {
                        onViewChange(defaultView);
                    }
                },
                onError: () => toast.error('Could not delete the view'),
            },
        );
    };

    return (
        <div className="flex min-w-0 flex-1 items-center gap-2">
            <div
                className="flex min-w-0 items-center gap-0.5 overflow-x-auto rounded-[9px] bg-muted p-[3px]"
                role="tablist"
                aria-label="Container views"
            >
                <ContainerViewTab
                    label="List"
                    icon={<List />}
                    selected={view === 'list'}
                    isDefault={defaultView === 'list'}
                    onSelect={() => onViewChange('list')}
                    onToggleDefault={() => handleMakeDefault('list')}
                />
                <ContainerViewTab
                    label="Board"
                    icon={<KanbanSquare />}
                    selected={view === 'board'}
                    isDefault={defaultView === 'board'}
                    onSelect={() => onViewChange('board')}
                    onToggleDefault={() => handleMakeDefault('board')}
                />
                {savedViews.map((savedView) => (
                    <ContainerViewTab
                        key={savedView.public_id}
                        label={savedView.name}
                        icon={
                            savedView.layout === 'board' ? (
                                <KanbanSquare />
                            ) : (
                                <List />
                            )
                        }
                        selected={view === savedView.public_id}
                        onSelect={() => onViewChange(savedView.public_id)}
                        menu={
                            <ContainerSavedViewMenu
                                name={savedView.name}
                                onEdit={() => onEdit(savedView)}
                                onDelete={() => handleDelete(savedView)}
                            />
                        }
                    />
                ))}
                <button
                    type="button"
                    onClick={onCreate}
                    className="inline-flex size-7 shrink-0 items-center justify-center rounded-[7px] text-muted-foreground outline-none hover:bg-background/60 hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring"
                    aria-label="Add a view"
                >
                    <Plus className="size-3.5" strokeWidth={2.4} />
                </button>
            </div>
            {filterSummary ? (
                <p className="hidden max-w-sm truncate text-xs text-muted-foreground lg:block">
                    {filterSummary}
                </p>
            ) : null}
        </div>
    );
}
