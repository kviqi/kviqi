/** An agent as the app shows it. */
export type TAgentData = App.Actions.Agent.Data.AgentData;

type TAgentKind = App.Enums.AgentKind;

/** What each kind of agent is called in the app. */
export const AGENT_KIND_LABELS: Record<TAgentKind, string> = {
    general: 'General',
    coding: 'Coding',
    code_review: 'Code review',
};
