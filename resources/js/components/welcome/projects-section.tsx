import { CheckList } from '@/components/welcome/check-list';
import { ProjectAskPreview } from '@/components/welcome/project-ask-preview';
import { ProjectBrainFlow } from '@/components/welcome/project-brain-flow';
import { SectionHeading } from '@/components/welcome/section-heading';
import { WelcomeSection } from '@/components/welcome/welcome-section';

const BRAIN_POINTS = [
    {
        title: 'Multimodal by default.',
        text: 'PDFs, Word, Excel, slides and images are read and summarised by AI the moment you upload them.',
    },
    {
        title: 'Agentic search.',
        text: 'Agents read the summaries first and open only the parts they need, so answers stay sharp and cheap.',
    },
    {
        title: 'Always current.',
        text: 'The overview, the AI status brief and what changed lately update as the work happens.',
    },
    {
        title: 'It learns your way of working.',
        text: 'Project skills tell agents how this team writes, tests and ships.',
    },
] as const;

/** Each project as a second brain: what feeds it, who asks it, and an answer from it. */
export function ProjectsSection() {
    return (
        <WelcomeSection id="projects" className="bg-muted/40">
            <SectionHeading
                eyebrow="Projects"
                title="Every project is a second brain"
                description="Tasks, comments, files, notes and chat all feed one place. Ask it anything, and every agent that works on the project starts with the full context."
            />
            <div className="mt-11">
                <ProjectBrainFlow />
            </div>
            <div className="mt-5 grid items-center gap-10 lg:grid-cols-[1.4fr_1fr]">
                <div aria-hidden className="min-w-0">
                    <ProjectAskPreview />
                </div>
                <CheckList items={BRAIN_POINTS} />
            </div>
        </WelcomeSection>
    );
}
