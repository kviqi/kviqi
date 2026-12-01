import { TaskSheetSectionHeading } from '@/components/containers/task-sheet-section-heading';
import { FileDropZone } from '@/components/project-files/file-drop-zone';
import { FileUploadList } from '@/components/project-files/file-upload-list';
import { ProjectFileList } from '@/components/project-files/project-file-list';
import {
    useTaskFilesActions,
    useTaskFilesContext,
} from '@/components/project-files/task-files-context';
import { Skeleton } from '@/components/ui/skeleton';
import { useFileUploads } from '@/hooks/use-file-uploads';
import { store as storeTaskFile } from '@/routes/tasks/files';

export interface ITaskFilesSectionProps {
    taskPublicId: string;
}

/**
 * "Files" in a task's details: the files on the task (those on its comments
 * show under them), and a place to attach more. They go into the task's project.
 */
export function TaskFilesSection({ taskPublicId }: ITaskFilesSectionProps) {
    const files = useTaskFilesContext();
    const actions = useTaskFilesActions();
    const uploads = useFileUploads(
        storeTaskFile.url({ task: taskPublicId }),
        (file) => actions?.put(file),
    );

    if (files === null || actions === null) {
        return null;
    }

    return (
        <section aria-labelledby="task-files-heading" className="grid gap-1.5">
            <div className="flex items-center gap-2">
                <TaskSheetSectionHeading id="task-files-heading">
                    Files
                </TaskSheetSectionHeading>
                {files.taskFiles.length > 0 ? (
                    <span className="text-[12.5px] text-muted-foreground">
                        {files.taskFiles.length}
                    </span>
                ) : null}
            </div>
            {files.isLoading ? (
                <Skeleton className="h-12 w-full rounded-[10px]" />
            ) : files.taskFiles.length > 0 ? (
                <ProjectFileList
                    files={files.taskFiles}
                    onOpen={(file) => actions.openFile(file.public_id)}
                    showsTask={false}
                    aria-label="Files on this task"
                />
            ) : null}
            <FileDropZone
                compact
                maxSizeMb={uploads.maxSizeMb}
                onFiles={(picked) => void uploads.upload(picked)}
            >
                <FileUploadList
                    uploads={uploads.uploads}
                    onDismiss={uploads.dismiss}
                />
            </FileDropZone>
        </section>
    );
}
