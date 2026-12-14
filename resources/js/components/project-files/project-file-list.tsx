import { ProjectFileRow } from '@/components/project-files/project-file-row';
import { useNow } from '@/hooks/use-now';
import type { TProjectFileData } from '@/lib/project-files';

export interface IProjectFileListProps {
    files: TProjectFileData[];
    onOpen(file: TProjectFileData): void;
    /** Names the task each is on; off for a task's own files. */
    showsTask?: boolean;
    /** Auto-loads small image thumbnails; off for large project file lists. */
    showsThumbnails?: boolean;
    'aria-label': string;
}

/** Files in rows, each opening its sheet. */
export function ProjectFileList({
    files,
    onOpen,
    showsTask = true,
    showsThumbnails = false,
    'aria-label': ariaLabel,
}: IProjectFileListProps) {
    const now = useNow();

    return (
        <ul aria-label={ariaLabel}>
            {files.map((file) => (
                <ProjectFileRow
                    key={file.public_id}
                    file={file}
                    now={now}
                    onOpen={onOpen}
                    showsTask={showsTask}
                    showsThumbnails={showsThumbnails}
                />
            ))}
        </ul>
    );
}
