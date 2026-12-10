import type { ComponentType } from 'react';
import { TOOL_LIST } from '@/components/welcome/constants';
import {
    AgentVisual,
    HandOffVisual,
    InstallVisual,
} from '@/components/welcome/how-it-works-visuals';
import { SectionHeading } from '@/components/welcome/section-heading';
import { WelcomeSection } from '@/components/welcome/welcome-section';

const STEPS: ReadonlyArray<{
    title: string;
    description: string;
    Visual: ComponentType;
}> = [
    {
        title: 'Install kviqi on a machine',
        description:
            'One command pairs your laptop or a server. It finds the AI tools that are already there.',
        Visual: InstallVisual,
    },
    {
        title: 'Give it a name and a job',
        description:
            'Pick the tool, the machine and its instructions. One for coding, one for research, one for the weekly report.',
        Visual: AgentVisual,
    },
    {
        title: 'Hand it work like anyone else',
        description:
            'Assign a task, tag it in a comment or message it. The answer comes back where you asked, with a todo to check it.',
        Visual: HandOffVisual,
    },
];

/** Three steps from an AI tool on your laptop to an agent on your team. */
export function HowItWorksSection() {
    return (
        <WelcomeSection id="how" className="bg-muted/40">
            <SectionHeading
                eyebrow="How it works"
                title="From a tool on your laptop to a teammate in three steps"
                description={`No new AI subscription. kviqi runs the official ${TOOL_LIST}, signed in with the plan you already pay for, or with your own API key, Google Vertex AI included.`}
            />
            <ol className="mt-11 grid gap-5 md:grid-cols-3">
                {STEPS.map(({ title, description, Visual }, index) => (
                    <li
                        key={title}
                        className="flex flex-col overflow-hidden rounded-2xl border border-border bg-card"
                    >
                        <div
                            aria-hidden
                            className="h-40 border-b border-border"
                        >
                            <Visual />
                        </div>
                        <div className="p-5">
                            <p className="text-[13px] font-bold text-primary">
                                Step {index + 1}
                            </p>
                            <h3 className="mt-1.5 text-[17px] font-bold">
                                {title}
                            </h3>
                            <p className="mt-1.5 text-[15px] leading-normal text-muted-foreground">
                                {description}
                            </p>
                        </div>
                    </li>
                ))}
            </ol>
        </WelcomeSection>
    );
}
