import { CheckList } from '@/components/welcome/check-list';
import { SectionHeading } from '@/components/welcome/section-heading';
import {
    TerminalBlock,
    TerminalCommand,
    TerminalOutput,
} from '@/components/welcome/terminal-block';
import { WelcomeSection } from '@/components/welcome/welcome-section';

const MCP_POINTS = [
    {
        title: 'Everything you can do.',
        text: 'Tasks, comments, todos, messages, standups and starting your agents, from Claude or any other AI that speaks MCP.',
    },
    {
        title: 'As you, and only you.',
        text: 'It has exactly your permissions and sees what you see. Disconnect it whenever you like.',
    },
    {
        title: 'Two ways in.',
        text: 'Add kviqi as a connector in the Claude apps and sign in, or run one command in Claude Code.',
    },
] as const;

/** kviqi's MCP server, so your own AI can work in it. */
export function McpSection() {
    return (
        <WelcomeSection id="mcp" isSplit>
            <div>
                <SectionHeading
                    eyebrow="MCP server"
                    title="Use kviqi from your own AI"
                    description="kviqi has a full MCP server. Ask your own Claude to plan a sprint, file the bugs from a call or catch you up on a project, and it does it in kviqi."
                />
                <CheckList items={MCP_POINTS} className="mt-6" />
            </div>
            <TerminalBlock>
                <TerminalCommand>
                    {
                        'claude mcp add --transport http kviqi \\\n    https://kviqi.example/mcp \\\n    --header "Authorization: Bearer kvq_…"'
                    }
                </TerminalCommand>
                <TerminalOutput>Added HTTP MCP server kviqi.</TerminalOutput>
                <TerminalCommand>
                    {'claude "What is overdue in Website relaunch?"'}
                </TerminalCommand>
                <span className="block">
                    Two tasks are overdue, both in the checkout redesign…
                </span>
            </TerminalBlock>
        </WelcomeSection>
    );
}
