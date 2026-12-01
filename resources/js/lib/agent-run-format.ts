import { formatCost } from '@/lib/format-cost';
import { formatMinutes } from '@/lib/format-minutes';

type TAgentRunData = App.Actions.AgentRun.Data.AgentRunData;

/**
 * "under 1 min", "7 min" or "1 h 5 min" between two moments. It takes both
 * ends, so it reads the same on the server and in the browser.
 */
export function formatRunDuration(fromIso: string, to: string | Date): string {
    const end = typeof to === 'string' ? new Date(to) : to;
    const minutes = Math.floor(
        (end.getTime() - new Date(fromIso).getTime()) / 60000,
    );

    return minutes < 1 ? 'under 1 min' : formatMinutes(minutes);
}

/**
 * The line under a finished run: "Run finished · 7 min · $0.18", "Run failed ·
 * timeout" or "Run stopped".
 */
export function agentRunOutcomeLabel(run: TAgentRunData): string {
    const duration =
        run.started_at !== null && run.finished_at !== null
            ? formatRunDuration(run.started_at, run.finished_at)
            : null;
    const cost = run.cost_usd !== null ? formatCost(run.cost_usd) : null;
    const parts =
        run.status === 'succeeded'
            ? ['Run finished', duration, cost]
            : run.status === 'failed'
              ? ['Run failed', run.error_code, duration]
              : ['Run stopped', duration];

    return parts.filter((part) => part !== null && part !== '').join(' · ');
}

/** What an active run is doing: its own words, its progress, or that it waits. */
export function agentRunProgressLabel(run: TAgentRunData): string {
    if (run.status === 'queued') {
        return `Waiting for ${run.runtime_name ?? 'your machine'} to pick this up`;
    }

    if (run.progress_text) {
        return run.progress_text;
    }

    return run.progress_percent !== null
        ? `Progress ${run.progress_percent}%`
        : 'Working';
}
