import { useMemo } from 'react';
import { describeSavedViewFilters } from '@/components/containers/container-saved-view-dialog';
import type {
    TContainerData,
    TContainerSavedViewData,
    TTeamData,
} from '@/components/containers/types';
import { useContainerTasksQuery } from '@/hooks/use-container-tasks-query';
import { useContainerView } from '@/hooks/use-container-view';
import { unwrapDataList } from '@/lib/container-task-board-query';

interface IUseContainerTaskViewsOptions {
    container: TContainerData;
    includeDone: boolean;
    savedView: TContainerSavedViewData | null;
    teams: TTeamData[] | { data: TTeamData[] };
}

/** The chosen view (built-in or saved), its layout and filters, and "Show done". */
export function useContainerTaskViews({
    container,
    includeDone,
    savedView,
    teams,
}: IUseContainerTaskViewsOptions) {
    const savedViews = useMemo(
        () => unwrapDataList(container.saved_views),
        [container.saved_views],
    );
    const teamOptions = useMemo(() => unwrapDataList(teams), [teams]);
    const { view, setView } = useContainerView(
        container.public_id,
        container.default_view,
        savedViews.map((saved) => saved.public_id),
    );
    const selectedSavedView =
        savedViews.find((saved) => saved.public_id === view) ?? null;
    const setShowDone = useContainerTasksQuery(
        container.public_id,
        includeDone,
        container.show_done_by_default,
        selectedSavedView?.public_id,
    );

    return {
        savedViews,
        teamOptions,
        view,
        setView,
        setShowDone,
        layout:
            selectedSavedView?.layout ?? (view === 'board' ? 'board' : 'list'),
        filterSummary: savedView
            ? describeSavedViewFilters(
                  savedView,
                  teamOptions,
                  unwrapDataList(container.users),
              )
            : null,
    };
}
