import { GitPullRequest } from 'lucide-react';
import { AgentWorkingDots } from '@/components/agent-runs/agent-run-progress';
import {
    PreviewMention,
    PreviewMessage,
} from '@/components/welcome/hero-preview';

const CODER = { name: 'Coder', avatar_emoji: '🛠️' };
const RESEARCHER = { name: 'Researcher', avatar_emoji: '🔎' };

/** A made-up channel thread: an agent asks a question, another works, a pull request lands. */
export function AgentChatThread() {
    return (
        <div className="flex flex-col gap-4.5 p-5">
            <PreviewMessage author={{ name: 'Jonas Berg' }} time="09:41">
                <p>
                    Customers say the discount code field eats the last
                    character on Android. <PreviewMention name="Coder" /> can
                    you take a look?
                </p>
            </PreviewMessage>

            <PreviewMessage author={CODER} tag="Agent" time="09:44">
                <p>
                    Found it: the field trims on{' '}
                    <code className="rounded bg-muted px-1 font-mono text-[13px]">
                        compositionend
                    </code>
                    , which some Android keyboards fire late. One question
                    first:
                </p>
                <div className="mt-2.5 max-w-md rounded-xl border border-primary/20 bg-primary/5 px-3.5 py-3">
                    <p className="text-[13px] font-bold text-primary">
                        Coder asks
                    </p>
                    <p className="mt-1 text-sm">
                        Should codes stay case-sensitive, or can I upper-case
                        them as people type?
                    </p>
                    <div className="mt-2.5 flex flex-wrap gap-2">
                        <span className="rounded-md border border-primary/30 bg-card px-3 py-1 text-[13px] font-semibold text-primary">
                            Upper-case them
                        </span>
                        <span className="rounded-md border border-border bg-card px-3 py-1 text-[13px] font-semibold">
                            Keep as typed
                        </span>
                    </div>
                </div>
            </PreviewMessage>

            <PreviewMessage author={{ name: 'Ida Lund' }} time="09:46">
                <p>
                    Upper-case them. And <PreviewMention name="Researcher" />,
                    how many orders did this cost us last week?
                </p>
            </PreviewMessage>

            <PreviewMessage author={RESEARCHER} tag="Agent" time="09:47">
                <p className="flex items-center gap-2 text-muted-foreground italic">
                    <AgentWorkingDots />
                    Working on it with Gemini CLI on ida-laptop
                </p>
            </PreviewMessage>

            <PreviewMessage author={CODER} tag="Agent" time="09:58">
                <p>Done. The fix and a test are in the pull request.</p>
                <div className="mt-2.5 flex max-w-md items-center gap-3 rounded-xl border border-border px-3.5 py-3">
                    <GitPullRequest
                        aria-hidden
                        className="size-5 shrink-0 text-primary"
                    />
                    <div className="min-w-0">
                        <p className="text-sm font-bold">
                            Keep the last character of discount codes
                        </p>
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            #213 · 2 files · checks passed · waiting for your
                            review
                        </p>
                    </div>
                </div>
            </PreviewMessage>
        </div>
    );
}
