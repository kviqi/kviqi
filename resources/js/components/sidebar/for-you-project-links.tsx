import { ContainerDot } from '@/components/containers/container-dot';
import { ForYouPanelLink } from '@/components/sidebar/for-you-panel-link';
import { SidebarPanelGroup } from '@/components/sidebar/sidebar-panel-group';

type TForYouProjectCount = App.Actions.ForYou.Data.ForYouProjectCountData;

export interface IForYouProjectLinksProps {
    projects: TForYouProjectCount[];
}

/** The projects with tasks in the person's inbox, each opening the inbox on it. */
export function ForYouProjectLinks({ projects }: IForYouProjectLinksProps) {
    if (projects.length === 0) {
        return null;
    }

    return (
        <SidebarPanelGroup title="By project">
            {projects.map((project) => (
                <ForYouPanelLink
                    key={project.public_id}
                    view="inbox"
                    project={project.public_id}
                    count={project.count}
                    leading={
                        <ContainerDot
                            publicId={project.public_id}
                            className="mx-1"
                        />
                    }
                >
                    {project.name}
                </ForYouPanelLink>
            ))}
        </SidebarPanelGroup>
    );
}
