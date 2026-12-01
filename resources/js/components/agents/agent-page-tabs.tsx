import { SegmentedControl } from '@/components/segmented-control';
import { usePageQuery } from '@/hooks/use-page-query';
import { replacePageUrl } from '@/lib/replace-page-url';

export type TAgentPageTab = 'overview' | 'routines';

/** The tab an agent's page shows, from `?tab=routines`. */
export function useAgentPageTab(): TAgentPageTab {
    return usePageQuery().get('tab') === 'routines' ? 'routines' : 'overview';
}

export interface IAgentPageTabsProps {
    value: TAgentPageTab;
    routineCount: number;
}

/** Overview or Routines on an agent's page; the URL keeps the choice. */
export function AgentPageTabs({ value, routineCount }: IAgentPageTabsProps) {
    const select = (tab: TAgentPageTab): void => {
        const url = new URL(window.location.href);

        if (tab === 'routines') {
            url.searchParams.set('tab', 'routines');
        } else {
            url.searchParams.delete('tab');
        }

        replacePageUrl(`${url.pathname}${url.search}`);
    };

    return (
        <SegmentedControl
            aria-label="Agent page"
            value={value}
            options={[
                { value: 'overview', label: 'Overview' },
                {
                    value: 'routines',
                    label:
                        routineCount > 0
                            ? `Routines (${routineCount})`
                            : 'Routines',
                },
            ]}
            onChange={select}
        />
    );
}
