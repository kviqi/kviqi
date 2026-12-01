import { X } from 'lucide-react';
import { AgentRunProgressBar } from '@/components/agent-runs/agent-run-progress';
import type { IFileUpload } from '@/hooks/use-file-uploads';

export interface IFileUploadListProps {
    uploads: IFileUpload[];
    onDismiss(id: number): void;
}

/** Files on their way up, with how far each got, and those that failed with why. */
export function FileUploadList({ uploads, onDismiss }: IFileUploadListProps) {
    if (uploads.length === 0) {
        return null;
    }

    return (
        <ul aria-label="Uploads" className="grid gap-1.5">
            {uploads.map((upload) => (
                <li
                    key={upload.id}
                    className="flex items-center gap-3 rounded-lg bg-muted/50 px-3 py-2 text-[13.5px]"
                >
                    <span className="min-w-0 flex-1 truncate font-medium">
                        {upload.name}
                        <span className="ml-1.5 font-normal text-muted-foreground">
                            {upload.size}
                        </span>
                    </span>
                    {upload.error === null ? (
                        <AgentRunProgressBar
                            percent={upload.percent}
                            label={`Uploading ${upload.name}`}
                            className="w-28"
                        />
                    ) : (
                        <>
                            <span role="alert" className="text-destructive">
                                {upload.error}
                            </span>
                            <button
                                type="button"
                                aria-label={`Dismiss ${upload.name}`}
                                onClick={() => onDismiss(upload.id)}
                                className="inline-flex size-8 items-center justify-center rounded-[7px] text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none pointer-coarse:size-11"
                            >
                                <X className="size-4" aria-hidden />
                            </button>
                        </>
                    )}
                </li>
            ))}
        </ul>
    );
}
