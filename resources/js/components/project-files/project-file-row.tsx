import { ListChecks } from 'lucide-react';
import { useState } from 'react';
import { ProjectFileImageViewer } from '@/components/project-files/project-file-image-viewer';
import { ProjectFileStatusPill } from '@/components/project-files/project-file-status-pill';
import { ProjectFileTypeIcon } from '@/components/project-files/project-file-type-icon';
import { formatRunDay } from '@/lib/format-run-day';
import {
    canInlinePreviewImage,
    fileAddedByText,
    formatFileSize,
} from '@/lib/project-files';
import type { TProjectFileData } from '@/lib/project-files';

export interface IProjectFileRowProps {
    file: TProjectFileData;
    now: Date | null;
    /** Opens the file's sheet. */
    onOpen(file: TProjectFileData): void;
    /** Names the task it is on; off where the list is a task's own. */
    showsTask?: boolean;
    /** Auto-loads small image thumbnails; off for large project file lists. */
    showsThumbnails?: boolean;
}

/**
 * Images at most this large get a real thumbnail in the row. `preview_url`
 * streams the stored file unchanged, so a bigger image would be pulled down in
 * full just to fill a 36px square; it keeps its icon instead, and the sheet
 * still shows it.
 */
const THUMBNAIL_MAX_BYTES = 2 * 1024 * 1024;

/**
 * One file: its type, name and state, the first line of what it says, who
 * added it and when, and its size. The row opens the file's sheet; an image's
 * thumbnail opens the image itself instead.
 */
export function ProjectFileRow({
    file,
    now,
    onOpen,
    showsTask = true,
    showsThumbnails = false,
}: IProjectFileRowProps) {
    const [showsImage, setShowsImage] = useState(false);

    if (file.preview === 'image' && file.preview_url !== null) {
        const thumbnailUrl =
            file.size <= THUMBNAIL_MAX_BYTES ? file.preview_url : null;

        return (
            <li className="flex min-h-11 w-full items-start gap-3 rounded-[7px] px-2.5 py-2.5 transition-colors hover:bg-muted/60">
                <button
                    type="button"
                    onClick={() => setShowsImage(true)}
                    aria-label={`Open the image ${file.name}`}
                    className="flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-muted text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    {thumbnailUrl !== null ? (
                        <img
                            src={thumbnailUrl}
                            alt=""
                            loading="lazy"
                            decoding="async"
                            fetchPriority="low"
                            className="size-full object-cover"
                        />
                    ) : (
                        <ProjectFileTypeIcon
                            file={file}
                            className="size-[18px]"
                        />
                    )}
                </button>
                <button
                    type="button"
                    onClick={() => onOpen(file)}
                    className="min-w-0 flex-1 rounded-[7px] text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <ProjectFileRowText
                        file={file}
                        now={now}
                        showsTask={showsTask}
                    />
                </button>
                <ProjectFileImageViewer
                    file={file}
                    open={showsImage}
                    onOpenChange={setShowsImage}
                />
            </li>
        );
    }

    return (
        <li>
            <button
                type="button"
                onClick={() => onOpen(file)}
                className="flex min-h-11 w-full items-start gap-3 rounded-[7px] px-2.5 py-2.5 text-left transition-colors hover:bg-muted/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <span className="flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-muted text-muted-foreground">
                    {showsThumbnails && canInlinePreviewImage(file) ? (
                        <img
                            src={file.preview_url}
                            alt=""
                            loading="lazy"
                            decoding="async"
                            className="size-full object-cover"
                        />
                    ) : (
                        <ProjectFileTypeIcon
                            file={file}
                            className="size-[18px]"
                        />
                    )}
                </span>
                <ProjectFileRowText
                    file={file}
                    now={now}
                    showsTask={showsTask}
                />
            </button>
        </li>
    );
}

interface IProjectFileRowTextProps {
    file: TProjectFileData;
    now: Date | null;
    showsTask: boolean;
}

/** The name, state, summary and details in a file's row. */
function ProjectFileRowText({
    file,
    now,
    showsTask,
}: IProjectFileRowTextProps) {
    return (
        <span className="min-w-0 flex-1">
            <span className="flex flex-wrap items-center gap-x-2 gap-y-1">
                <span className="truncate text-[14.5px] font-semibold">
                    {file.name}
                </span>
                <ProjectFileStatusPill
                    status={file.status}
                    reason={file.unreadable_reason}
                    className="max-w-64"
                />
            </span>
            {file.summary_first_line ? (
                <span className="mt-0.5 block truncate text-[13.5px] text-foreground/80">
                    {file.summary_first_line}
                </span>
            ) : null}
            <span className="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-[12.5px] text-muted-foreground">
                <span>{fileAddedByText(file)}</span>
                <time
                    dateTime={file.created_at}
                    suppressHydrationWarning
                    className="before:content-['·_']"
                >
                    {formatRunDay(file.created_at, now)}
                </time>
                <span className="before:content-['·_']">
                    {formatFileSize(file.size)}
                </span>
                {file.version_number > 1 ? (
                    <span className="before:content-['·_']">
                        Version {file.version_number}
                    </span>
                ) : null}
                {showsTask && file.task_title ? (
                    <span className="inline-flex min-w-0 items-center gap-1 before:content-['·_']">
                        <ListChecks className="size-3 shrink-0" aria-hidden />
                        <span className="truncate">{file.task_title}</span>
                    </span>
                ) : null}
            </span>
        </span>
    );
}
