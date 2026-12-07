import { useCallback, useSyncExternalStore } from 'react';

const LAST_AGENT_STORAGE_KEY = 'task_agent_chat_last_agents';

const listeners = new Set<() => void>();
let lastAgents = readStoredAgents();

/** The agent last chatted with, by container public id. */
function readStoredAgents(): Record<string, string> {
    if (typeof window === 'undefined') {
        return {};
    }

    try {
        const stored: unknown = JSON.parse(
            localStorage.getItem(LAST_AGENT_STORAGE_KEY) ?? '{}',
        );

        return stored !== null && typeof stored === 'object'
            ? (stored as Record<string, string>)
            : {};
    } catch {
        return {};
    }
}

function rememberAgent(containerPublicId: string, agentPublicId: string): void {
    if (lastAgents[containerPublicId] === agentPublicId) {
        return;
    }

    lastAgents = { ...lastAgents, [containerPublicId]: agentPublicId };

    try {
        localStorage.setItem(
            LAST_AGENT_STORAGE_KEY,
            JSON.stringify(lastAgents),
        );
    } catch {
        // Storage can be blocked; the choice then lasts until the page reloads.
    }

    listeners.forEach((listener) => listener());
}

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

function getSnapshot(): Record<string, string> {
    return lastAgents;
}

const noAgents: Record<string, string> = {};

function getServerSnapshot(): Record<string, string> {
    return noAgents;
}

export interface IUseTaskAgentChatLastAgentReturn {
    /** The agent last chatted with in this container, if any. */
    lastAgentPublicId: string | null;
    rememberAgent(agentPublicId: string): void;
}

/**
 * The agent last used in a container's chat panel, remembered in this
 * browser per container, so the panel opens on it next time.
 */
export function useTaskAgentChatLastAgent(
    containerPublicId: string,
): IUseTaskAgentChatLastAgentReturn {
    const agents = useSyncExternalStore(
        subscribe,
        getSnapshot,
        getServerSnapshot,
    );
    const remember = useCallback(
        (agentPublicId: string): void =>
            rememberAgent(containerPublicId, agentPublicId),
        [containerPublicId],
    );

    return {
        lastAgentPublicId: agents[containerPublicId] ?? null,
        rememberAgent: remember,
    };
}
