import { useState } from 'react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { usePageQuery } from '@/hooks/use-page-query';
import type { TAgentData } from '@/lib/agent-kinds';
import { replacePageUrl } from '@/lib/replace-page-url';

/** An agent's public id to edit it, `new` to create one, or null for none. */
export type TAgentDialogTarget = string | null;

export const NEW_AGENT = 'new';

/**
 * An Agents page URL (the list or one agent's page) with the create or edit
 * dialog open, or with none when the target is null.
 */
export function agentDialogUrl(
    target: TAgentDialogTarget,
    pagePath: string,
): string {
    if (target === null) {
        return pagePath;
    }

    const query =
        target === NEW_AGENT
            ? `${NEW_AGENT}=1`
            : `agent=${encodeURIComponent(target)}`;

    return `${pagePath}?${query}`;
}

/**
 * Opens (or with null closes) the agent dialog on the Agents page you are
 * on. Only the URL changes, on the client, so nothing is fetched again.
 */
export function showAgentDialog(
    target: TAgentDialogTarget,
    pagePath: string,
): void {
    replacePageUrl(agentDialogUrl(target, pagePath));
}

/** Which agent dialog the URL opens: `?new=1` or `?agent=<public id>`. */
export function useAgentDialogTarget(): TAgentDialogTarget {
    const params = usePageQuery();

    return params.has(NEW_AGENT) ? NEW_AGENT : params.get('agent');
}

export interface IUseAgentFormDialogReturn {
    /** The agent being edited, or null when creating one. */
    formAgent: TAgentData | null;
    isFormOpen: boolean;
    openForm(agent: TAgentData | null): void;
    onFormOpenChange(open: boolean): void;
}

/**
 * The create and edit dialog of the Agents pages, driven by `?new=1` or
 * `?agent=<public id>` on the current page so the section panel can open it
 * too.
 */
export function useAgentFormDialog(
    agents: TAgentData[],
    canCreate: boolean,
): IUseAgentFormDialogReturn {
    const { currentUrl } = useCurrentUrl();
    const target = useAgentDialogTarget();
    const isCreating = target === NEW_AGENT && canCreate;
    const editingAgent =
        target !== null && target !== NEW_AGENT
            ? (agents.find(
                  (agent) => agent.public_id === target && agent.can_edit,
              ) ?? null)
            : null;
    const isFormOpen = isCreating || editingAgent !== null;

    // Keep showing the last agent while the dialog animates closed.
    const [shownAgent, setShownAgent] = useState<TAgentData | null>(
        editingAgent,
    );

    if (isFormOpen && shownAgent !== editingAgent) {
        setShownAgent(editingAgent);
    }

    return {
        formAgent: isFormOpen ? editingAgent : shownAgent,
        isFormOpen,
        openForm: (agent) =>
            showAgentDialog(agent?.public_id ?? NEW_AGENT, currentUrl),
        onFormOpenChange: (open) => {
            if (!open) {
                showAgentDialog(null, currentUrl);
            }
        },
    };
}
