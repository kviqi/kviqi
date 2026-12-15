import { agentToolLabel } from '@/lib/agent-tools';
import { ui as apiDocs } from '@/routes/scramble/docs';

export const API_DOCS_URL = apiDocs.url();

/** Where kviqi's code lives. */
export const GITHUB_URL = 'https://github.com/kviqi/kviqi';

/** kviqi's licence, as its SPDX id. */
export const LICENSE_NAME = 'FSL-1.1-MIT';

/** kviqi's licence text on GitHub. */
export const LICENSE_URL = `${GITHUB_URL}/blob/main/LICENSE.md`;

/** The AI tools kviqi can run an agent with, in the order the hero cycles through them. */
export const AGENT_TOOLS = [
    'claude',
    'codex',
    'cursor',
    'antigravity',
    'gemini',
    'qwen',
    'opencode',
].map(agentToolLabel);

/** "Claude Code, Codex, Cursor, Antigravity, Gemini CLI, Qwen Code or opencode". */
export const TOOL_LIST = new Intl.ListFormat('en', {
    type: 'disjunction',
}).format(AGENT_TOOLS);

export const NAV_SECTIONS = [
    { label: 'How it works', href: '#how' },
    { label: 'Agents', href: '#agents' },
    { label: 'Projects', href: '#projects' },
    { label: 'Chat', href: '#chat' },
    { label: 'Your machine', href: '#runtime' },
    { label: 'MCP', href: '#mcp' },
    { label: 'Open source', href: '#open' },
] as const;
