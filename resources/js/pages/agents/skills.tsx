import { Head, setLayoutProps } from '@inertiajs/react';
import Heading from '@/components/heading';
import { SkillList } from '@/components/skills/skill-list';
import { index as agentsIndex } from '@/routes/agents';
import { index as skillsIndex, store as storeSkill } from '@/routes/skills';

interface ISkillsPageProps {
    skills: App.Actions.Skill.Data.SkillData[];
}

/**
 * The workspace's skills: know-how every agent here gets, and reads when a
 * task needs it. A project's or an agent's own skill of the same name wins.
 */
export default function SkillsPage({ skills }: ISkillsPageProps) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Agents', href: agentsIndex() },
            { title: 'Skills', href: skillsIndex() },
        ],
    });

    return (
        <>
            <Head title="Skills" />
            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 px-4 py-6 md:px-8">
                <Heading
                    title="Skills"
                    description="Know-how every agent in this workspace gets, such as how you write release notes or triage a bug. An agent sees each skill's name and when to use it, and reads the rest when a task needs it. Projects and agents can have their own skills too, which win over one here of the same name."
                />
                <SkillList
                    skills={skills}
                    createUrl={storeSkill.url()}
                    emptyText="No workspace skills yet."
                />
            </div>
        </>
    );
}
