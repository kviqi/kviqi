import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { ContainerPageHeader } from '@/components/containers/container-page-header';
import { ProjectNoteCard } from '@/components/containers/project-notes/project-note-card';
import { ProjectNoteComposer } from '@/components/containers/project-notes/project-note-composer';
import { ProjectTabs } from '@/components/containers/project-overview/project-tabs';
import type { TContainerData } from '@/components/containers/types';
import { Button } from '@/components/ui/button';
import { show as showContainer } from '@/routes/containers';
import { index as containerNotes } from '@/routes/containers/notes';

type TProjectNote = App.Actions.ProjectNote.Data.ProjectNoteData;

interface IContainerNotesPageProps {
    container: TContainerData;
    board: App.Actions.ProjectNote.Data.ProjectNoteBoardData;
    /** How many more of the latest notes "Show older notes" adds. */
    notes_per_page: number;
}

/** A project's notice board: pinned notes on top, then the latest. */
export default function ContainerNotesPage({
    container,
    board,
    notes_per_page: notesPerPage,
}: IContainerNotesPageProps) {
    const isEmpty = board.pinned.length === 0 && board.latest.length === 0;

    setLayoutProps({
        breadcrumbs: [
            { title: container.name, href: showContainer(container.public_id) },
        ],
    });

    return (
        <>
            <Head title={`${container.name} Notice board`} />
            <div className="min-h-full bg-background px-4 pt-4 pb-6 md:px-6 md:pt-[18px]">
                <ContainerPageHeader container={container} />
                <ProjectTabs container={container} />
                <div className="mt-5 flex max-w-3xl flex-col gap-3.5">
                    <ProjectNoteComposer
                        containerPublicId={container.public_id}
                    />
                    {isEmpty ? (
                        <p className="text-sm text-muted-foreground">
                            No notes yet. Post the first thing everyone on the
                            project should know.
                        </p>
                    ) : null}
                    <NoteSection title="Pinned" notes={board.pinned} />
                    <NoteSection title="Latest" notes={board.latest} />
                    {board.has_older ? (
                        <Button
                            asChild
                            variant="outline"
                            className="self-center"
                        >
                            <Link
                                href={containerNotes.url(container.public_id, {
                                    query: {
                                        latest:
                                            board.latest.length + notesPerPage,
                                    },
                                })}
                                only={['board']}
                                preserveScroll
                                preserveState
                                replace
                            >
                                Show older notes
                            </Link>
                        </Button>
                    ) : null}
                </div>
            </div>
        </>
    );
}

function NoteSection({
    title,
    notes,
}: {
    title: string;
    notes: TProjectNote[];
}) {
    if (notes.length === 0) {
        return null;
    }

    return (
        <section aria-label={title} className="flex flex-col gap-3">
            <h2 className="mt-1.5 text-[13px] font-semibold text-muted-foreground">
                {title}
            </h2>
            {notes.map((note) => (
                <ProjectNoteCard key={note.public_id} note={note} />
            ))}
        </section>
    );
}
