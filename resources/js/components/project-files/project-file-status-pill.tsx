import { StatusPill } from '@/components/status-sets/status-pill';
import { PROJECT_FILE_STATUS_PILLS } from '@/lib/project-files';

export interface IProjectFileStatusPillProps {
    status: App.Enums.ProjectFileStatus;
    /** Why kviqi couldn't read it, said in place of the general words. */
    reason?: string | null;
    className?: string;
}

/**
 * "Reading…", or why kviqi couldn't read the file ("Can't read this file
 * yet" or "Couldn't read it" when it doesn't say); nothing once it is read.
 */
export function ProjectFileStatusPill({
    status,
    reason = null,
    className,
}: IProjectFileStatusPillProps) {
    const pill = PROJECT_FILE_STATUS_PILLS[status];

    if (pill === null) {
        return null;
    }

    return (
        <StatusPill
            name={status === 'processing' ? pill.label : (reason ?? pill.label)}
            color={pill.color}
            className={className}
        />
    );
}
