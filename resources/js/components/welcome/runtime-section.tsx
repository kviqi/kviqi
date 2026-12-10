import { Download } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { CheckList } from '@/components/welcome/check-list';
import { TOOL_LIST } from '@/components/welcome/constants';
import { SectionHeading } from '@/components/welcome/section-heading';
import {
    TerminalBlock,
    TerminalCommand,
    TerminalOutput,
} from '@/components/welcome/terminal-block';
import { WelcomeSection } from '@/components/welcome/welcome-section';
import { DESKTOP_APP_DOWNLOAD_URL } from '@/lib/desktop-app';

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
                    description={`A small program on your computer runs your agents with the tools you already have: ${TOOL_LIST}. Your own agents use your own login or API key, which stays on your machine.`}
                />
                <CheckList items={RUNTIME_POINTS} className="mt-6" />
                <div className="mt-6 flex flex-wrap items-center gap-x-4 gap-y-2">
                    <Button asChild variant="outline" className="min-h-11">
                        <a href={DESKTOP_APP_DOWNLOAD_URL}>
                            <Download aria-hidden />
                            Download the desktop app for Linux
                        </a>
                    </Button>
                    <p className="text-sm text-muted-foreground">
                        It has kviqi built in, so there's nothing else to
                        install.
                    </p>
                </div>
            </div>
        </WelcomeSection>
    );
}
