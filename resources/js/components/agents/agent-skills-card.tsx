import { Link } from '@inertiajs/react';
import { PageCard } from '@/components/page-card';
import { SkillList } from '@/components/skills/skill-list';
import type { TAgentData } from '@/lib/agent-kinds';
import { store as storeAgentSkill } from '@/routes/agents/skills';
import { skills as projectSkills } from '@/routes/containers/settings';
import { index as skillsIndex } from '@/routes/skills';

type TAgentSkillsData = App.Actions.Skill.Data.AgentSkillsData;

export interface IAgentSkillsCardProps {
    agent: TAgentData;
    skills: TAgentSkillsData;
}

/**
 * "Skills": the agent's own, then what it gets from the workspace and from
 * each project while it works there. Its own win on a name clash.
 */
export function AgentSkillsCard({ agent, skills }: IAgentSkillsCardProps) {
    return (
        <PageCard title="Skills">
            <div className="mt-2 grid gap-4">
                <SkillList
                    skills={skills.own}
                    createUrl={
                        agent.can_edit
                            ? storeAgentSkill.url(agent.public_id)
                            : undefined
                    }
                    emptyText="No skills of its own."
                    compact
                />
                <InheritedSkills
                    title="From the workspace"
                    href={skillsIndex.url()}
                    names={skills.workspace}
                />
                {skills.projects.map((project) => (
                    <InheritedSkills
                        key={project.public_id}
                        title={`In ${project.name}`}
                        href={projectSkills.url(project.public_id)}
                        names={project.names}
                    />
                ))}
            </div>
        </PageCard>
    );
}

interface IInheritedSkillsProps {
    title: string;
    href: string;
    names: string[];
}

function InheritedSkills({ title, href, names }: IInheritedSkillsProps) {
    if (names.length === 0) {
        return null;
    }

    return (
        <div className="text-[13px]">
            <Link
                href={href}
                className="font-medium text-foreground hover:underline"
            >
                {title}
            </Link>
            <p className="mt-0.5 font-mono text-muted-foreground">
                {names.join(', ')}
            </p>
        </div>
    );
}
