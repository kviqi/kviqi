import { Github } from 'lucide-react';
import { GITHUB_URL, LICENSE_NAME } from '@/components/welcome/constants';
import {
    TerminalBlock,
    TerminalCommand,
} from '@/components/welcome/terminal-block';

const STACK = ['Laravel', 'React + TypeScript', 'Rust', LICENSE_NAME];

/** kviqi's GitHub repository as a card, and the commands to run it yourself. */
export function OpenSourceRepoCard() {
    return (
        <>
            <a
                href={GITHUB_URL}
                className="block rounded-2xl border border-sidebar-border bg-sidebar-control p-5.5 transition-colors hover:bg-sidebar-hover focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none"
            >
                <span className="flex items-center gap-2.5">
                    <Github
                        aria-hidden
                        className="size-5 text-sidebar-strong"
                    />
                    <b className="text-[17px] text-sidebar-strong">
                        kviqi / kviqi
                    </b>
                    <span className="ml-auto rounded-full border border-sidebar-border px-2 py-0.5 text-xs text-sidebar-muted">
                        Public
                    </span>
                </span>
                <span className="mt-3 block text-[15px] leading-normal">
                    Tasks, chat and AI agents in one place. The server, the web
                    app and the runtime that runs agents on your machine.
                </span>
                <span className="mt-4 flex flex-wrap gap-x-4 gap-y-1.5 text-[13px] text-sidebar-muted">
                    {STACK.map((item) => (
                        <span key={item}>{item}</span>
                    ))}
                </span>
            </a>
            <TerminalBlock className="border border-sidebar-border bg-black/25">
                <TerminalCommand>git clone {GITHUB_URL}</TerminalCommand>
                <TerminalCommand>cd kviqi && composer setup</TerminalCommand>
                <TerminalCommand>composer run dev</TerminalCommand>
            </TerminalBlock>
        </>
    );
}
