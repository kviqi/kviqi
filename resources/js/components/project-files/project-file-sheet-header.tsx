import { Link } from '@inertiajs/react';
import { ListChecks } from 'lucide-react';
import { ProjectFileStatusPill } from '@/components/project-files/project-file-status-pill';
import { ProjectFileTypeIcon } from '@/components/project-files/project-file-type-icon';
import { SheetDescription, SheetTitle } from '@/components/ui/sheet';
import { useNow } from '@/hooks/use-now';
import { formatRunDay } from '@/lib/format-run-day';
import { fileAddedByText, formatFileSize } from '@/lib/project-files';
import type { TProjectFileData } from '@/lib/project-files';
import { show as showTask } from '@/routes/tasks';

export interface IProjectFileSheetHeaderProps {
    file: TProjectFileData;
}

/** The top of a file's sheet: its type and name, state, who added it, its size and the task it is on. */
export function ProjectFileSheetHeader({ file }: IProjectFileSheetHeaderProps) {
    const now = useNow();

    return (
        <header className="flex items-start gap-3">
            <span className="flex size-11 shrink-0 items-center justify-center rounded-[10px] bg-muted text-muted-foreground">
                <ProjectFileTypeIcon file={file} className="size-5" />
            </span>
            <div className="min-w-0 flex-1">
                <SheetTitle className="text-lg font-bold break-words">
                    {file.name}
                </SheetTitle>
                <SheetDescription className="mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-1 text-[13px]">
                    <span>
                        {fileAddedByText(file)}{' '}
                        <time
                            dateTime={file.created_at}
                            suppressHydrationWarning
                        >
                            {formatRunDay(file.created_at, now)}
                        </time>
                    </span>
                    <span className="before:content-['·_']">
                        {formatFileSize(file.size)}
                    </span>
                    <span className="before:content-['·_']">
                        Version {file.version_number}
                    </span>
                    {file.reader === 'ai' ? (
                        <span className="before:content-['·_']">
                            Read by AI
                        </span>
                    ) : null}
                    {file.status === 'processing' ? (
                        <ProjectFileStatusPill status={file.status} />
                    ) : null}
                </SheetDescription>
                {file.task_public_id && file.task_title ? (
                    <Link
                        href={showTask(file.task_public_id)}
                        className="mt-1.5 inline-flex max-w-full items-center gap-1.5 rounded-md text-xs font-medium text-primary hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <ListChecks className="size-3.5 shrink-0" aria-hidden />
                        <span className="truncate">
                            Task: {file.task_title}
                        </span>
                    </Link>
                ) : null}
            </div>
        </header>
    );
}
