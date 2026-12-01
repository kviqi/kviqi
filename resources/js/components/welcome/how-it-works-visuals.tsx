import { GitPullRequest } from 'lucide-react';
import type { ReactNode } from 'react';
import { UserAvatar } from '@/components/user-avatar';
import {
    TerminalBlock,
    TerminalCommand,
    TerminalOutput,
} from '@/components/welcome/terminal-block';

/** A small white row in a step's picture. */
function VisualRow({ children }: { children: ReactNode }) {
    return (
        <div className="flex items-center gap-2.5 rounded-[10px] border border-border bg-card px-3 py-2.5 text-[13px] text-muted-foreground">
            {children}
        </div>
    );
}

/** A grey chip with a few words, such as the machine an agent runs on. */
function VisualChip({ children }: { children: ReactNode }) {
    return (
        <span className="rounded-md border border-border bg-card px-2 py-0.5 text-xs text-muted-foreground">
            {children}
        </span>
    );
}

/** Step 1: the install command finding the tools already on the machine. */
export function InstallVisual() {
    return (
        <TerminalBlock className="h-full rounded-none text-[12.5px] leading-6">
            <TerminalCommand>curl -fsSL …/install | sh</TerminalCommand>
            <TerminalOutput>Found claude, codex and gemini</TerminalOutput>
            <TerminalOutput>Paired as "ida-laptop"</TerminalOutput>
            <span className="block">kviqi is running.</span>
        </TerminalBlock>
    );
}

/** Step 2: an agent with a name, a job, a tool and a machine. */
export function AgentVisual() {
    return (
        <div className="flex h-full flex-col gap-2.5 bg-muted/40 p-4">
            <VisualRow>
                <UserAvatar
                    user={{ name: 'Researcher', avatar_emoji: '🔎' }}
                    variant="tile"
                    className="size-7 rounded-lg"
                />
                <span className="min-w-0">
                    <b className="block text-sm text-foreground">Researcher</b>
                    Digs into bugs and writes up what it finds
                </span>
            </VisualRow>
            <div className="flex flex-wrap gap-1.5">
                <span className="rounded-md bg-primary px-2 py-0.5 text-xs font-semibold text-primary-foreground">
                    Claude Code
                </span>
                <VisualChip>Runs on ida-laptop</VisualChip>
                <VisualChip>Asks before big changes</VisualChip>
            </div>
        </div>
    );
}

/** Step 3: a task assigned to an agent, its pull request and a todo to check it. */
export function HandOffVisual() {
    return (
        <div className="flex h-full flex-col gap-2 bg-muted/40 p-4">
            <VisualRow>
                <b className="min-w-0 flex-1 truncate text-sm text-foreground">
                    Fix the broken invoice PDF
                </b>
                <span className="rounded-full bg-primary/10 px-2 py-0.5 text-xs font-semibold text-primary">
                    Coder
                </span>
            </VisualRow>
            <VisualRow>
                <GitPullRequest aria-hidden className="size-4 text-primary" />
                Opened pull request #212 · checks passed
            </VisualRow>
            <VisualRow>Todo for you: review Coder's fix</VisualRow>
        </div>
    );
}
