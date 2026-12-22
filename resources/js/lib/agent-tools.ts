type TRuntimeToolData = App.Actions.AgentRuntime.Data.RuntimeToolData;

/** The stand-in agent every runtime has, for trying kviqi without an AI tool. */
export const PRETEND_AGENT_TOOL = 'pretend';

export const AGENT_TOOL_LABELS: Record<string, string> = {
    [PRETEND_AGENT_TOOL]: 'Pretend agent',
    claude: 'Claude Code',
    gemini: 'Gemini CLI',
    codex: 'Codex',
    cursor: 'Cursor',
    'cursor-cloud': 'Cursor Cloud',
    greptile: 'Greptile',
    api: 'API',
    qwen: 'Qwen Code',
    antigravity: 'Antigravity',
    opencode: 'opencode',
};

/** Where a tool can get its model, other than its own login or key. */
const PROVIDER_LABELS: Record<string, string> = {
    vertex: 'Vertex AI',
    deepseek: 'DeepSeek',
    qwen: 'Qwen',
    custom: 'another API',
    openai: 'OpenAI',
    openrouter: 'OpenRouter',
    anthropic: 'Anthropic',
};

/** Tools kviqi can run. A tool a newer runtime finds is listed, but can't be picked yet. */
export function isRunnableAgentTool(tool: string): boolean {
    return Object.hasOwn(AGENT_TOOL_LABELS, tool);
}

export function agentToolLabel(tool: string): string {
    return AGENT_TOOL_LABELS[tool] ?? tool;
}

/** A tool on a machine, and where it gets its model: "Claude Code via Vertex AI". */
export function runtimeToolLabel(tool: TRuntimeToolData): string {
    const label = agentToolLabel(tool.id);
    const provider = tool.provider
        ? (PROVIDER_LABELS[tool.provider] ?? tool.provider)
        : undefined;

    return provider ? `${label} via ${provider}` : label;
}
