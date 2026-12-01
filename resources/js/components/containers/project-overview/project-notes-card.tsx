import { Link } from '@inertiajs/react';
import { ProjectNoteCard } from '@/components/containers/project-notes/project-note-card';
import { PageCard } from '@/components/page-card';

type TProjectNote = App.Actions.ProjectNote.Data.ProjectNoteData;

interface IProjectNotesCardProps {
    notes: TProjectNote[];
    /** The project's notice board. */
    notesHref: string;
}

/** The notice board's pinned and latest notes, on the overview. */
export function ProjectNotesCard({ notes, notesHref }: IProjectNotesCardProps) {
    return (
        <PageCard
            title="Notice board"
            aside={
                <Link
                    href={notesHref}
                    className="text-[13px] font-semibold text-primary hover:underline"
                >
                    {notes.length === 0 ? 'Post a note' : 'All notes'}
                </Link>
            }
        >
            {notes.length === 0 ? (
                <p className="mt-3 text-sm text-muted-foreground">
                    Notes everyone on the project should see go here.
                </p>
            ) : (
                <div className="mt-3 flex flex-col gap-2.5">
                    {notes.map((note) => (
                        <ProjectNoteCard key={note.public_id} note={note} />
                    ))}
                </div>
            )}
        </PageCard>
    );
}
