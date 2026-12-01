import { TaskDescriptionView } from '@/components/containers/task-description-view';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import { useProjectFileText } from '@/hooks/use-project-file-text';

export interface IProjectFileTextPreviewProps {
    filePublicId: string;
    versionNumber: number;
    /** Markdown renders; plain text keeps its lines. */
    isMarkdown: boolean;
}

/** A text or Markdown file's contents, part by part, with "Show more" for a long one. */
export function ProjectFileTextPreview({
    filePublicId,
    versionNumber,
    isMarkdown,
}: IProjectFileTextPreviewProps) {
    const { chunks, isLoading, hasMore, loadMore } = useProjectFileText(
        filePublicId,
        versionNumber,
    );

    if (chunks.length === 0) {
        return isLoading ? (
            <div className="grid gap-2" aria-busy aria-label="Loading">
                <Skeleton className="h-4 w-3/4" />
                <Skeleton className="h-4 w-full" />
                <Skeleton className="h-4 w-2/3" />
            </div>
        ) : (
            <p className="text-sm text-muted-foreground">It has no text.</p>
        );
    }

    const text = chunks.map((chunk) => chunk.content).join('\n\n');

    return (
        <div className="grid gap-2">
            <div className="max-h-[60vh] overflow-y-auto rounded-lg border border-border bg-muted/30 p-3">
                {isMarkdown ? (
                    <TaskDescriptionView value={text} />
                ) : (
                    <pre className="font-mono text-[12.5px] leading-relaxed whitespace-pre-wrap text-foreground">
                        {text}
                    </pre>
                )}
            </div>
            {hasMore ? (
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={loadMore}
                    disabled={isLoading}
                    className="h-11 justify-self-start md:h-8"
                >
                    {isLoading ? <Spinner /> : null}
                    Show more
                </Button>
            ) : null}
        </div>
    );
}
