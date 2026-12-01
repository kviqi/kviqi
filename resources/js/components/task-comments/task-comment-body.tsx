import { TASK_GROUP_MENTIONS } from '@/lib/group-mentions';
import type { TTaskCommentData } from '@/lib/task-comment-helpers';

export interface ITaskCommentBodyProps {
    comment: TTaskCommentData;
}

export function TaskCommentBody({ comment }: ITaskCommentBodyProps) {
    const segments = buildMentionSegments(comment);

    return (
        <p className="mt-0.5 text-[14.5px] leading-normal break-words whitespace-pre-wrap text-foreground">
            {segments.map((segment, index) =>
                segment.type === 'mention' ? (
                    <span
                        key={`${segment.value}-${index}`}
                        className="rounded-[4px] bg-primary/10 px-0.5 font-medium text-primary"
                    >
                        @{segment.value}
                    </span>
                ) : (
                    <span key={`${segment.value}-${index}`}>
                        {segment.value}
                    </span>
                ),
            )}
        </p>
    );
}

type TBodySegment =
    | { type: 'text'; value: string }
    | { type: 'mention'; value: string };

function buildMentionSegments(comment: TTaskCommentData): TBodySegment[] {
    if (!comment.body.includes('@')) {
        return [{ type: 'text', value: comment.body }];
    }

    const names = [
        ...new Set([
            ...comment.mentions.map((mention) => mention.name),
            ...TASK_GROUP_MENTIONS.map((group) => group.name),
        ]),
    ].sort((a, b) => b.length - a.length);
    const pattern = new RegExp(
        `(?<![\\p{L}\\p{N}._%+-])@(?:${names.map(escapeRegExp).join('|')})(?![\\p{L}\\p{N}])`,
        'giu',
    );
    const segments: TBodySegment[] = [];
    let lastIndex = 0;

    for (const match of comment.body.matchAll(pattern)) {
        const start = match.index ?? 0;

        if (start > lastIndex) {
            segments.push({
                type: 'text',
                value: comment.body.slice(lastIndex, start),
            });
        }

        segments.push({ type: 'mention', value: match[0].slice(1) });
        lastIndex = start + match[0].length;
    }

    if (lastIndex < comment.body.length) {
        segments.push({ type: 'text', value: comment.body.slice(lastIndex) });
    }

    return segments.length > 0
        ? segments
        : [{ type: 'text', value: comment.body }];
}

function escapeRegExp(value: string): string {
    return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}
