import { router } from '@inertiajs/react';
import { usePollWhile } from '@/hooks/use-poll-while';
import { useRealtimeConnected } from '@/hooks/use-realtime-connected';

const reloadAgentPage = async (): Promise<void> => {
    router.reload({ only: ['agent', 'runs'], showProgress: false });
};

/**
 * Keeps one agent's page current on servers without Reverb: it polls the
 * agent and its runs while the agent works. With Reverb, the `agent_working`,
 * `agent` and `agent_identity` subjects reload them through the workspace's
 * subject map.
 */
export function useAgentPageLive(isWorking: boolean): void {
    const isRealtimeConnected = useRealtimeConnected();

    usePollWhile(reloadAgentPage, isWorking && !isRealtimeConnected);
}
