import { Head } from '@inertiajs/react';
import type { TContainerData } from '@/components/containers/types';
import Heading from '@/components/heading';
import { SkillList } from '@/components/skills/skill-list';
import { store as storeProjectSkill } from '@/routes/containers/skills';

interface IContainerSkillsPageProps {
    container: TContainerData;
    skills: App.Actions.Skill.Data.SkillData[];
}

/** The skills every agent working in this container gets. */
export default function ContainerSkillsSettings({
    container,
    skills,
}: IContainerSkillsPageProps) {
    return (
        <>
            <Head title={`${container.name} skills`} />
            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Skills"
                    description="Know-how every agent gets while it works on tasks here. One of these wins over a workspace skill of the same name, and an agent's own skill wins over both."
                />
                <SkillList
                    skills={skills}
                    createUrl={storeProjectSkill.url(container.public_id)}
                    emptyText="No skills for this project yet."
                />
            </div>
        </>
    );
}
