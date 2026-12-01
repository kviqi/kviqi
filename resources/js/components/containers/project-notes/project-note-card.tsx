import { router } from '@inertiajs/react';
import {
    MoreHorizontal,
    Pencil,
    Pin,
    PinOff,
    SmilePlus,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { Reactions } from '@/components/reactions';
import { RelativeTime } from '@/components/relative-time';
import {
    COMPOSER_TEXTAREA_CLASS,
    ComposerBox,
    ComposerCancelAndSubmit,
    submitOnModEnter,
} from '@/components/task-comments/composer-box';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { UserAvatar } from '@/components/user-avatar';
import { REACTION_OPTIONS } from '@/lib/reactions';
import type { TReactionEmoji } from '@/lib/reactions';
import { cn } from '@/lib/utils';
import {
    destroy as destroyNote,
    pin as pinNote,
    update as updateNote,
} from '@/routes/notes';
import { store as storeReaction } from '@/routes/notes/reactions';

type TProjectNote = App.Actions.ProjectNote.Data.ProjectNoteData;

interface IProjectNoteCardProps {
    note: TProjectNote;
}

/**
 * What a change to a note reloads: the overview's notes or the board, and for
 * a note posted or deleted, what changed lately. A page ignores the ones it lacks.
 */
const NOTE_PROPS = ['notes', 'board'];
const NOTE_AND_ACTIVITY_PROPS = ['notes', 'board', 'recent_activity'];

/**
 * A note on the notice board: who posted it and when, its text, and its
 * reactions. Its menu pins, edits or deletes it, as the viewer may.
 */
export function ProjectNoteCard({ note }: IProjectNoteCardProps) {
    const [isEditing, setIsEditing] = useState(false);
    const [draft, setDraft] = useState(note.body);
    const [confirmDelete, setConfirmDelete] = useState(false);
    const [busy, setBusy] = useState(false);
    const hasMenu = note.can_pin || note.can_edit || note.can_delete;
    const visit = (only: string[]) => ({
        preserveScroll: true,
        only,
        onStart: () => setBusy(true),
        onFinish: () => setBusy(false),
    });
    const [PinIcon, pinLabel] = note.is_pinned
        ? [PinOff, 'Unpin']
        : [Pin, 'Pin to the top'];

    const react = (emoji: TReactionEmoji): void => {
        router.post(
            storeReaction.url(note.public_id),
            { emoji },
            visit(NOTE_PROPS),
        );
    };
    const save = (): void => {
        router.put(
            updateNote.url(note.public_id),
            { body: draft },
            {
                ...visit(NOTE_PROPS),
                onSuccess: () => setIsEditing(false),
            },
        );
    };

    return (
        <article
            className={cn(
                'rounded-xl border px-4 py-3.5',
                note.is_pinned
                    ? 'border-amber-200 bg-amber-50 dark:border-amber-900/60 dark:bg-amber-950/30'
                    : 'border-border bg-card',
            )}
        >
            <div className="flex items-center gap-2 text-[13px] text-muted-foreground">
                <UserAvatar
                    user={note.author}
                    variant="tile"
                    className="size-6 rounded-md text-[11px]"
                />
                <b className="font-semibold text-foreground">
                    {note.author.name}
                </b>
                <span aria-hidden>·</span>
                <RelativeTime value={note.created_at} />
                {note.edited_at ? <span>· edited</span> : null}
                {note.is_pinned ? (
                    <span className="inline-flex items-center gap-1 text-xs font-semibold text-amber-800 dark:text-amber-300">
                        <Pin className="size-3" aria-hidden />
                        Pinned
                    </span>
                ) : null}
                {hasMenu ? (
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                className="ml-auto size-8"
                                aria-label="Note actions"
                            >
                                <MoreHorizontal aria-hidden />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            {note.can_pin ? (
                                <DropdownMenuItem
                                    onSelect={() =>
                                        router.put(
                                            pinNote.url(note.public_id),
                                            { pinned: !note.is_pinned },
                                            visit(NOTE_PROPS),
                                        )
                                    }
                                >
                                    <PinIcon aria-hidden />
                                    {pinLabel}
                                </DropdownMenuItem>
                            ) : null}
                            {note.can_edit ? (
                                <DropdownMenuItem
                                    onSelect={() => {
                                        setDraft(note.body);
                                        setIsEditing(true);
                                    }}
                                >
                                    <Pencil aria-hidden />
                                    Edit
                                </DropdownMenuItem>
                            ) : null}
                            {note.can_delete ? (
                                <DropdownMenuItem
                                    variant="destructive"
                                    onSelect={() => setConfirmDelete(true)}
                                >
                                    <Trash2 aria-hidden />
                                    Delete
                                </DropdownMenuItem>
                            ) : null}
                        </DropdownMenuContent>
                    </DropdownMenu>
                ) : null}
            </div>

            {isEditing ? (
                <form
                    className="mt-2"
                    onSubmit={(event) => {
                        event.preventDefault();
                        save();
                    }}
                >
                    <ComposerBox
                        toolbar={
                            <ComposerCancelAndSubmit
                                submitLabel="Save"
                                processing={busy}
                                disabled={draft.trim() === ''}
                                onCancel={() => setIsEditing(false)}
                            />
                        }
                    >
                        <textarea
                            value={draft}
                            onChange={(event) => setDraft(event.target.value)}
                            onKeyDown={submitOnModEnter}
                            aria-label="Note text"
                            rows={3}
                            autoFocus
                            className={COMPOSER_TEXTAREA_CLASS}
                        />
                    </ComposerBox>
                </form>
            ) : (
                <p className="mt-2 text-[14.5px] leading-relaxed break-words whitespace-pre-wrap text-foreground">
                    {note.body}
                </p>
            )}

            <div className="mt-2 flex flex-wrap items-center gap-1.5">
                <Reactions
                    reactions={note.reactions}
                    disabled={busy}
                    onToggle={react}
                />
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={busy}
                            className="mt-1.5 h-6 rounded-full px-2 text-muted-foreground"
                            aria-label="Add a reaction"
                        >
                            <SmilePlus aria-hidden />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        align="start"
                        className="flex gap-1 p-1"
                    >
                        {REACTION_OPTIONS.map((option) => (
                            <DropdownMenuItem
                                key={option.emoji}
                                aria-label={option.label}
                                className="justify-center text-lg"
                                onSelect={() => react(option.emoji)}
                            >
                                {option.glyph}
                            </DropdownMenuItem>
                        ))}
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>

            <ConfirmDestructiveDialog
                open={confirmDelete}
                title="Delete this note?"
                description="It comes off the notice board for everyone on the project."
                confirmLabel="Delete note"
                isProcessing={busy}
                onOpenChange={setConfirmDelete}
                onConfirm={() =>
                    router.delete(destroyNote.url(note.public_id), {
                        ...visit(NOTE_AND_ACTIVITY_PROPS),
                        onSuccess: () => setConfirmDelete(false),
                    })
                }
            />
        </article>
    );
}
