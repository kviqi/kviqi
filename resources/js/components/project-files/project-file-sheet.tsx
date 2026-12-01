import { TaskDescriptionView } from '@/components/containers/task-description-view';
import { TaskSheetSectionHeading } from '@/components/containers/task-sheet-section-heading';
import { ProjectFileActions } from '@/components/project-files/project-file-actions';
import { ProjectFilePreview } from '@/components/project-files/project-file-preview';
import { ProjectFileReadText } from '@/components/project-files/project-file-read-text';
import { ProjectFileSheetHeader } from '@/components/project-files/project-file-sheet-header';
import { ProjectFileUnreadableNotice } from '@/components/project-files/project-file-unreadable-notice';
import { ProjectFileVersions } from '@/components/project-files/project-file-versions';
import { Sheet, SheetContent } from '@/components/ui/sheet';
import { Skeleton } from '@/components/ui/skeleton';
import { useProjectFile } from '@/hooks/use-project-file';
import { showsReadText } from '@/lib/project-files';

type TProjectFileDetailData =
    App.Actions.ProjectFile.Data.ProjectFileDetailData;

export interface IProjectFileSheetProps {
    /** The file to show; the sheet is closed while it is null. */
    filePublicId: string | null;
    onClose(): void;
    /** Something about the file changed here, so lists of files load again. */
    onChanged?(): void;
}

/** A file in full: what it says, a preview, its versions, and rename, download and delete. */
export function ProjectFileSheet({
    filePublicId,
    onClose,
    onChanged = () => {},
}: IProjectFileSheetProps) {
    const { detail, refetch } = useProjectFile(filePublicId);

    return (
        <Sheet
            open={filePublicId !== null}
            onOpenChange={(open) => {
                if (!open) {
                    onClose();
                }
            }}
        >
            <SheetContent
                side="right"
                className="flex w-full flex-col gap-0 overflow-y-auto sm:max-w-2xl"
            >
                {detail === null ? (
                    <div
                        className="grid gap-3 p-5"
                        aria-busy
                        aria-label="Loading"
                    >
                        <Skeleton className="h-6 w-1/2" />
                        <Skeleton className="h-4 w-1/3" />
                        <Skeleton className="h-40 w-full" />
                    </div>
                ) : (
                    <ProjectFileSheetBody
                        detail={detail}
                        onChanged={() => {
                            void refetch();
                            onChanged();
                        }}
                        onDeleted={() => {
                            onChanged();
                            onClose();
                        }}
                    />
                )}
            </SheetContent>
        </Sheet>
    );
}

interface IProjectFileSheetBodyProps {
    detail: TProjectFileDetailData;
    onChanged(): void;
    onDeleted(): void;
}

function ProjectFileSheetBody({
    detail,
    onChanged,
    onDeleted,
}: IProjectFileSheetBodyProps) {
    const { file } = detail;

    return (
        <div className="grid gap-6 p-5 pr-12">
            <ProjectFileSheetHeader file={file} />
            <ProjectFileUnreadableNotice file={file} onChanged={onChanged} />
            <ProjectFileActions
                file={file}
                onChanged={onChanged}
                onDeleted={onDeleted}
            />
            <section
                aria-labelledby="file-summary-heading"
                className="grid gap-1.5"
            >
                <TaskSheetSectionHeading id="file-summary-heading">
                    What it says
                </TaskSheetSectionHeading>
                <TaskDescriptionView
                    value={file.summary ?? ''}
                    emptyText={
                        file.status === 'processing'
                            ? 'kviqi is still reading it.'
                            : 'No summary.'
                    }
                />
            </section>
            <section
                aria-labelledby="file-preview-heading"
                className="grid gap-1.5"
            >
                <TaskSheetSectionHeading id="file-preview-heading">
                    Preview
                </TaskSheetSectionHeading>
                <ProjectFilePreview file={file} />
                {showsReadText(file) ? (
                    <ProjectFileReadText file={file} />
                ) : null}
            </section>
            <ProjectFileVersions
                filePublicId={file.public_id}
                versions={detail.versions}
                onChanged={onChanged}
            />
        </div>
    );
}
