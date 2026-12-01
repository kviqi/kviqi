type TAgentRunStatus = App.Enums.AgentRunStatus;

/** What each run status is called in the app. */
export const AGENT_RUN_STATUS_LABELS: Record<TAgentRunStatus, string> = {
    queued: 'Waiting',
    running: 'Running',
    succeeded: 'Finished',
    failed: 'Failed',
    cancelled: 'Cancelled',
};

/** The theme color each run status is tinted with. */
export const AGENT_RUN_STATUS_COLORS: Record<TAgentRunStatus, string> = {
    queued: 'var(--muted-foreground)',
    running: 'var(--messages-working)',
    succeeded: 'var(--messages-done)',
    failed: 'var(--destructive)',
    cancelled: 'var(--muted-foreground)',
};

/** Teal text dark enough to read on a soft teal tint, for agents at work. */
export const WORKING_STRONG_TEXT_CLASS =
    'text-[color-mix(in_oklab,var(--messages-working)_45%,var(--foreground))]';
