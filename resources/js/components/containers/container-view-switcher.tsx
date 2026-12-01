import { useState } from 'react';
import { ContainerSavedViewDialog } from '@/components/containers/container-saved-view-dialog';
import { ContainerViewTabs } from '@/components/containers/container-view-tabs';
import type {
    TContainerData,
    TContainerSavedViewData,
    TTeamData,
} from '@/components/containers/types';

export interface IContainerViewSwitcherProps {
    container: TContainerData;
    teams: TTeamData[];
    view: string;
    savedViews: TContainerSavedViewData[];
    filterSummary: string | null;
    onViewChange(view: string): void;
}

/** The view tabs, with the dialog that adds or edits a saved view. */
export function ContainerViewSwitcher({
    container,
    teams,
    view,
    savedViews,
    filterSummary,
    onViewChange,
}: IContainerViewSwitcherProps) {
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editingView, setEditingView] =
        useState<TContainerSavedViewData | null>(null);

    const openDialog = (nextView: TContainerSavedViewData | null): void => {
        setEditingView(nextView);
        setDialogOpen(true);
    };

    return (
        <>
            <ContainerViewTabs
                containerPublicId={container.public_id}
                view={view}
                defaultView={container.default_view}
                savedViews={savedViews}
                filterSummary={filterSummary}
                onViewChange={onViewChange}
                onCreate={() => openDialog(null)}
                onEdit={openDialog}
            />
            <ContainerSavedViewDialog
                open={dialogOpen}
                container={container}
                teams={teams}
                view={editingView}
                onOpenChange={setDialogOpen}
            />
        </>
    );
}
