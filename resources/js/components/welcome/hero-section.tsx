import { AGENT_TOOLS, TOOL_LIST } from '@/components/welcome/constants';
import { GithubLink } from '@/components/welcome/github-link';
import { HeroPreview } from '@/components/welcome/hero-preview';
import { HeroToolPicker } from '@/components/welcome/hero-tool-picker';
import { WelcomeCta } from '@/components/welcome/welcome-cta';
import { useRotatingIndex } from '@/hooks/use-rotating-index';
import { BETA_NOTICE } from '@/lib/beta-notice';

export interface IHeroSectionProps {
    isAuthenticated: boolean;
}

/** What kviqi is in one line, with the AI tool in it changing, a way in, and a task with an agent on it. */
export function HeroSection({ isAuthenticated }: IHeroSectionProps) {
    const { index, pick } = useRotatingIndex(AGENT_TOOLS.length, 2200);
    const toolName = AGENT_TOOLS[index];

    return (
        <section className="bg-linear-to-b from-primary/5 to-background to-70%">
            <div className="mx-auto grid max-w-6xl items-center gap-14 px-4 py-16 sm:px-8 sm:py-24 lg:grid-cols-[1fr_1.05fr]">
                <div>
                    <a
                        href="#open"
                        className="inline-flex items-center gap-2 rounded-full border border-primary/20 bg-card py-1 pr-3 pl-1 text-[13px] font-semibold text-primary"
                    >
                        <span className="rounded-full bg-primary px-2 py-0.5 text-xs text-primary-foreground">
                            Free
                        </span>
                        Source available on GitHub
                    </a>
                    <h1 className="mt-5 text-4xl leading-[1.04] font-extrabold tracking-tight text-balance sm:text-5xl lg:text-6xl">
                        <span className="sr-only">
                            Turn {TOOL_LIST} into an agent workforce
                        </span>
                        {/* "Turn <tool>" always fills line one, so the headline keeps its height whichever tool shows. */}
                        <span aria-hidden>
                            <span className="block whitespace-nowrap">
                                Turn{' '}
                                <span
                                    key={toolName}
                                    className="inline-block animate-in border-b-4 border-primary/25 text-primary duration-300 fade-in slide-in-from-bottom-2"
                                >
                                    {toolName}
                                </span>
                            </span>
                            <span className="block">
                                into an agent workforce
                            </span>
                        </span>
                    </h1>
                    <p className="mt-6 text-lg leading-relaxed text-pretty text-muted-foreground sm:text-xl">
                        kviqi gives the AI tools you already use a desk in your
                        team. Assign them tasks, tag them in comments and chat
                        with them, next to the people they work with.
                    </p>
                    <HeroToolPicker
                        activeIndex={index}
                        onPick={pick}
                        className="mt-6"
                    />
                    <div className="mt-8 flex flex-col gap-2.5 sm:flex-row">
                        <WelcomeCta
                            isAuthenticated={isAuthenticated}
                            label="Get started, it's free"
                        />
                        <GithubLink label="View the code" size="lg" />
                    </div>
                    <p className="mt-6 max-w-xl rounded-[10px] border border-primary/15 bg-primary/5 px-3 py-2.5 text-sm text-pretty text-muted-foreground">
                        {BETA_NOTICE}
                    </p>
                </div>
                <HeroPreview toolName={toolName} />
            </div>
        </section>
    );
}
