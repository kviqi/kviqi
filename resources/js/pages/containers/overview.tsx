import { Head, setLayoutProps } from '@inertiajs/react';
import { ContainerBriefPanel } from '@/components/containers/container-brief-panel';
import { ContainerPageHeader } from '@/components/containers/container-page-header';
import { ProjectActivityCard } from '@/components/containers/project-overview/project-activity-card';
import { ProjectAttentionCard } from '@/components/containers/project-overview/project-attention-card';
import { ProjectNotesCard } from '@/components/containers/project-overview/project-notes-card';
import { ProjectStatusCard } from '@/components/containers/project-overview/project-status-card';
import { ProjectTabs } from '@/components/containers/project-overview/project-tabs';
import type { TContainerData } from '@/components/containers/types';
import {
    show as showContainer,
    tasks as containerTasks,
} from '@/routes/containers';
import { index as containerFiles } from '@/routes/containers/files';
import { index as containerNotes } from '@/routes/containers/notes';

interface IContainerOverviewPageProps {
    container: TContainerData;
    overview: App.Actions.Container.Data.ProjectOverviewData;
    recent_activity: App.Actions.Container.Data.ProjectActivityData[];
    notes: App.Actions.ProjectNote.Data.ProjectNoteData[];
    container_brief: App.Actions.ContainerBrief.Data.ContainerBriefStateData;
}

/**
 * A project's home: how it's going, its status brief, what needs attention
 * and what changed lately, with its tasks one tab away.
 */
export default function ContainerOverviewPage({
    container,
    overview,
    recent_activity: recentActivity,
    notes,
    container_brief: containerBrief,
}: IContainerOverviewPageProps) {
    const tasksHref = containerTasks.url(container.public_id);
    const notesHref = containerNotes.url(container.public_id);
    const filesHref = containerFiles.url(container.public_id);

    setLayoutProps({
        breadcrumbs: [
            {
                title: container.name,
                href: showContainer(container.public_id),
            },
        ],
    });

    return (
        <>
            <Head title={container.name} />
            <div className="min-h-full bg-background px-4 pt-4 pb-6 md:px-6 md:pt-[18px]">
                <ContainerPageHeader container={container} />
                <ProjectTabs container={container} />
                <div className="mt-5 grid max-w-6xl grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1.55fr)_minmax(0,1fr)]">
                    <div className="flex min-w-0 flex-col gap-4">
                        <ProjectStatusCard
                            overview={overview}
                            tasksHref={tasksHref}
                        />
                        <ContainerBriefPanel
                            containerPublicId={container.public_id}
                            brief={containerBrief}
                            defaultExpanded
                            className="mt-0 rounded-xl px-4 py-3"
                        />
                        <ProjectActivityCard
                            activity={recentActivity}
                            notesHref={notesHref}
                            filesHref={filesHref}
                        />
                    </div>
                    {/* Files and chat join this column later. */}
                    <div className="flex min-w-0 flex-col gap-4">
                        <ProjectNotesCard notes={notes} notesHref={notesHref} />
                        <ProjectAttentionCard
                            tasks={overview.needs_attention}
                        />
                    </div>
                </div>
            </div>
        </>
    );
}
