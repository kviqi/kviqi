import { CheckList } from '@/components/welcome/check-list';
import { SectionHeading } from '@/components/welcome/section-heading';
import {
    TerminalBlock,
    TerminalCommand,
    TerminalOutput,
} from '@/components/welcome/terminal-block';
import { WelcomeSection } from '@/components/welcome/welcome-section';

const RUNTIME_POINTS = [
    {
        title: 'One command.',
        text: 'Copy it from the Runtimes page. It installs kviqi, pairs it and keeps it running on your Mac, Linux box or server.',
    },
    {
        title: 'Your permissions.',
        text: 'Agents only see what the person who started them can see.',
    },
    {
        title: 'Shared agents for the team.',
        text: "Agents everyone can use run on a shared server with your company's API key or Vertex AI project, never on one person's subscription.",
    },
] as const;

/** Agents run on your own computer, with the tools you already have. */
export function RuntimeSection() {
    return (
        <WelcomeSection id="runtime" isSplit className="bg-muted/40">
            <TerminalBlock className="order-last lg:order-first">
                <TerminalCommand>
                    {
                        'curl -fsSL https://kviqi.example/kviqi/install \\\n    | sh -s -- --token 7Hq2…'
                    }
                </TerminalCommand>
                <TerminalOutput>
                    Installed kviqi 0.7.0 to ~/.local/bin/kviqi
                </TerminalOutput>
                <TerminalOutput>Paired as "ida-laptop".</TerminalOutput>
                <span className="block">
                    kviqi is running, and starts by itself whenever you log in.
                </span>
            </TerminalBlock>
            <div>
                <SectionHeading
                    eyebrow="Runs on your machine"
                    title="Your agents use the tools you already have"
                    description="A small program on your computer runs your agents with the tools you already have: Claude Code, Codex, Cursor, Gemini CLI or Qwen Code. Your own agents use your own login or API key, which stays on your machine."
                />
                <CheckList items={RUNTIME_POINTS} className="mt-6" />
            </div>
        </WelcomeSection>
    );
}
