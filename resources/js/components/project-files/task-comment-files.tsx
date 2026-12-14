import { ProjectFileStatusPill } from '@/components/project-files/project-file-status-pill';
import { ProjectFileTypeIcon } from '@/components/project-files/project-file-type-icon';
import {
    useTaskFilesActions,
    useTaskFilesContext,
} from '@/components/project-files/task-files-context';
import { canInlinePreviewImage, formatFileSize } from '@/lib/project-files';

export interface ITaskCommentFilesProps {
    commentPublicId: string;
}

/** The files attached to a comment, as small chips that open them. */
export function TaskCommentFiles({ commentPublicId }: ITaskCommentFilesProps) {
    const actions = useTaskFilesActions();
    const files =
        useTaskFilesContext()?.filesByComment.get(commentPublicId) ?? [];

    if (actions === null || files.length === 0) {
        return null;
    }

    return (
        <ul
            aria-label="Attached files"
            className="mt-1.5 flex flex-wrap gap-1.5"
        >
            {files.map((file) => (
                <li key={file.public_id}>
                    {canInlinePreviewImage(file) ? (
                        <button
                            type="button"
                            onClick={() => actions.openFile(file.public_id)}
                            className="group flex max-w-72 flex-col overflow-hidden rounded-lg border border-border bg-background text-left transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <img
                                src={file.preview_url}
                                alt={file.name}
                                loading="lazy"
                                decoding="async"
                                className="max-h-44 w-full bg-muted/40 object-contain"
                            />
                            <span className="flex items-center gap-1.5 px-2.5 py-1.5 text-[12.5px]">
                                <span className="min-w-0 truncate font-medium">
                                    {file.name}
                                </span>
                                <span className="shrink-0 text-muted-foreground">
                                    {formatFileSize(file.size)}
                                </span>
                                <ProjectFileStatusPill
                                    status={file.status}
                                    className="h-5"
                                />
                            </span>
                        </button>
                    ) : (
                        <button
                            type="button"
                            onClick={() => actions.openFile(file.public_id)}
                            className="inline-flex min-h-11 max-w-72 items-center gap-2 rounded-lg border border-border bg-background px-2.5 py-1 text-left text-[13px] transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:min-h-9"
                        >
                            <ProjectFileTypeIcon
                                file={file}
                                className="size-4 shrink-0 text-muted-foreground"
                            />
                            <span className="min-w-0 truncate font-medium">
                                {file.name}
                            </span>
                            <span className="shrink-0 text-muted-foreground">
                                {formatFileSize(file.size)}
                            </span>
                            <ProjectFileStatusPill
                                status={file.status}
                                className="h-5"
                            />
                        </button>
                    )}
                </li>
            ))}
        </ul>
    );
}
