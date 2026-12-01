import { Download, Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { ProjectFileReadAgainButton } from '@/components/project-files/project-file-read-again-button';
import { RenameProjectFileDialog } from '@/components/project-files/rename-project-file-dialog';
import { Button } from '@/components/ui/button';
import { useProjectFileActions } from '@/hooks/use-project-file-actions';
import { isStuckReading } from '@/lib/project-files';
import type { TProjectFileData } from '@/lib/project-files';
import { download as downloadFile } from '@/routes/files';

export interface IProjectFileActionsProps {
    file: TProjectFileData;
    /** It was renamed or is being read again, so whatever shows it loads again. */
    onChanged(): void;
    onDeleted(): void;
}

/** Download, Rename and Delete for a file, with the rename dialog and the delete confirmation. */
export function ProjectFileActions({
    file,
    onChanged,
    onDeleted,
}: IProjectFileActionsProps) {
    const actions = useProjectFileActions(file, onChanged);
    const [isRenameOpen, setIsRenameOpen] = useState(false);
    const [isDeleteOpen, setIsDeleteOpen] = useState(false);

    return (
        <div className="flex flex-wrap gap-2">
            <Button asChild variant="outline" className="h-11 md:h-9">
                <a href={downloadFile.url(file.public_id)} download>
                    <Download aria-hidden />
                    Download
                </a>
            </Button>
            <Button
                type="button"
                variant="outline"
                className="h-11 md:h-9"
                onClick={() => setIsRenameOpen(true)}
            >
                <Pencil aria-hidden />
                Rename
            </Button>
            {file.can_delete ? (
                <Button
                    type="button"
                    variant="outline"
                    className="h-11 text-destructive md:h-9"
                    onClick={() => setIsDeleteOpen(true)}
                >
                    <Trash2 aria-hidden />
                    Delete
                </Button>
            ) : null}
            {file.status === 'ready' || isStuckReading(file) ? (
                <ProjectFileReadAgainButton
                    file={file}
                    onChanged={onChanged}
                    quiet
                />
            ) : null}
            <RenameProjectFileDialog
                name={file.name}
                open={isRenameOpen}
                onOpenChange={setIsRenameOpen}
                processing={actions.isRenaming}
                error={actions.renameError}
                onRename={(name) =>
                    actions.rename(name, () => setIsRenameOpen(false))
                }
            />
            <ConfirmDestructiveDialog
                open={isDeleteOpen}
                onOpenChange={setIsDeleteOpen}
                title={`Delete ${file.name}?`}
                description="It goes with all its versions, from the project and any task it is on, and agents can no longer read it. This cannot be undone."
                confirmLabel="Delete file"
                isProcessing={actions.isDeleting}
                onConfirm={() => actions.remove(onDeleted)}
            />
        </div>
    );
}
