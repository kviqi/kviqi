import { Download } from 'lucide-react';
import { TaskSheetSectionHeading } from '@/components/containers/task-sheet-section-heading';
import { FileDropZone } from '@/components/project-files/file-drop-zone';
import { FileUploadList } from '@/components/project-files/file-upload-list';
import { useFileUploads } from '@/hooks/use-file-uploads';
import { useNow } from '@/hooks/use-now';
import { formatRunDay } from '@/lib/format-run-day';
import { formatFileSize } from '@/lib/project-files';
import { download as downloadFile } from '@/routes/files';
import { store as storeVersion } from '@/routes/files/versions';

type TProjectFileVersionData =
    App.Actions.ProjectFile.Data.ProjectFileVersionData;

export interface IProjectFileVersionsProps {
    filePublicId: string;
    versions: TProjectFileVersionData[];
    /** A new version went up, so the sheet loads again. */
    onChanged(): void;
}

/** "Versions", newest first, each to download, and "Upload a new version". */
export function ProjectFileVersions({
    filePublicId,
    versions,
    onChanged,
}: IProjectFileVersionsProps) {
    const now = useNow();
    const { uploads, isUploading, maxSizeMb, upload, dismiss } = useFileUploads(
        storeVersion.url(filePublicId),
        onChanged,
    );

    return (
        <section aria-labelledby="file-versions-heading" className="grid gap-2">
            <TaskSheetSectionHeading id="file-versions-heading">
                Versions
            </TaskSheetSectionHeading>
            <ul className="grid gap-0.5">
                {versions.map((version) => (
                    <li
                        key={version.number}
                        className="flex min-h-11 items-center gap-3 rounded-[7px] px-2 text-[13.5px] hover:bg-muted/60 md:min-h-9"
                    >
                        <span className="w-20 shrink-0 font-semibold">
                            Version {version.number}
                        </span>
                        <span className="min-w-0 flex-1 truncate text-muted-foreground">
                            {version.uploaded_by_name ?? 'Someone'} ·{' '}
                            <time
                                dateTime={version.created_at}
                                suppressHydrationWarning
                            >
                                {formatRunDay(version.created_at, now)}
                            </time>{' '}
                            · {formatFileSize(version.size)}
                            {version.is_current ? ' · Current' : ''}
                        </span>
                        <a
                            href={downloadFile.url(filePublicId, {
                                query: { version: version.number },
                            })}
                            download
                            aria-label={`Download version ${version.number}`}
                            className="inline-flex size-8 items-center justify-center rounded-[7px] text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none pointer-coarse:size-11"
                        >
                            <Download className="size-4" aria-hidden />
                        </a>
                    </li>
                ))}
            </ul>
            <FileDropZone
                compact
                single
                label="Upload a new version"
                maxSizeMb={maxSizeMb}
                disabled={isUploading}
                onFiles={(files) => void upload(files)}
            >
                <FileUploadList uploads={uploads} onDismiss={dismiss} />
            </FileDropZone>
        </section>
    );
}
