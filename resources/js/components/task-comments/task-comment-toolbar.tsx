import { Ellipsis, ListTodo, Pencil, Reply, Trash2 } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { REACTION_OPTIONS } from '@/lib/reactions';
import type { TReactionEmoji } from '@/lib/reactions';

const BUTTON_CLASS =
    'flex size-8 shrink-0 items-center justify-center rounded-md text-muted-foreground transition hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50 data-[state=open]:bg-muted pointer-coarse:size-11';

export interface ITaskCommentToolbarProps {
    authorName: string;
    busy: boolean;
    canManage: boolean;
    onReply?(): void;
    onToggleReaction(emoji: TReactionEmoji): void;
    onAddTodo(): void;
    onEdit(): void;
    onDelete(): void;
}

/**
 * The bar over a comment: quick reactions, Reply, and a menu with Add to my
 * todos, Edit and Delete. It floats on hover or focus, and stays in the tab
 * order while hidden; on touch screens it sits under the comment instead.
 */
export function TaskCommentToolbar({
    authorName,
    busy,
    canManage,
    onReply,
    onToggleReaction,
    onAddTodo,
    onEdit,
    onDelete,
}: ITaskCommentToolbarProps) {
    return (
        <div
            role="toolbar"
            aria-label={`Actions for the comment from ${authorName}`}
            className="absolute -top-4 right-4 z-10 flex items-center gap-0.5 rounded-lg border border-border bg-popover p-0.5 text-popover-foreground reveal-on-hover shadow-sm pointer-coarse:static pointer-coarse:mt-1.5 pointer-coarse:w-fit pointer-coarse:shadow-none"
        >
            {REACTION_OPTIONS.map((option) => (
                <button
                    key={option.emoji}
                    type="button"
                    disabled={busy}
                    aria-label={`React with ${option.label}`}
                    title={option.label}
                    onClick={() => onToggleReaction(option.emoji)}
                    className={`${BUTTON_CLASS} text-base leading-none`}
                >
                    <span aria-hidden>{option.glyph}</span>
                </button>
            ))}
            {onReply ? (
                <button
                    type="button"
                    aria-label="Reply"
                    title="Reply"
                    onClick={onReply}
                    className={BUTTON_CLASS}
                >
                    <Reply className="size-4" aria-hidden />
                </button>
            ) : null}
            <DropdownMenu>
                <DropdownMenuTrigger
                    type="button"
                    aria-label="More comment actions"
                    title="More"
                    className={BUTTON_CLASS}
                >
                    <Ellipsis className="size-4" aria-hidden />
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" className="z-[60] w-48">
                    <DropdownMenuItem onSelect={onAddTodo}>
                        <ListTodo aria-hidden />
                        Add to my todos
                    </DropdownMenuItem>
                    {canManage ? (
                        <>
                            <DropdownMenuItem disabled={busy} onSelect={onEdit}>
                                <Pencil aria-hidden />
                                Edit
                            </DropdownMenuItem>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem
                                variant="destructive"
                                disabled={busy}
                                onSelect={onDelete}
                            >
                                <Trash2 aria-hidden />
                                Delete
                            </DropdownMenuItem>
                        </>
                    ) : null}
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    );
}
