import { useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import {
    COMPOSER_TEXTAREA_CLASS,
    ComposerBox,
    ComposerSendButton,
    submitOnModEnter,
} from '@/components/task-comments/composer-box';
import { Checkbox } from '@/components/ui/checkbox';
import { store as storeNote } from '@/routes/containers/notes';

interface IProjectNoteComposerProps {
    containerPublicId: string;
}

/** Posts a note everyone on the project sees, pinned to the top if asked. */
export function ProjectNoteComposer({
    containerPublicId,
}: IProjectNoteComposerProps) {
    const form = useForm({ body: '', pinned: false });

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                form.post(storeNote.url(containerPublicId), {
                    preserveScroll: true,
                    only: ['notes', 'board', 'recent_activity'],
                    onSuccess: () => form.reset(),
                });
            }}
        >
            <ComposerBox
                className="bg-card"
                toolbar={
                    <>
                        <label className="inline-flex items-center gap-2 px-1 text-[13px] text-muted-foreground">
                            <Checkbox
                                checked={form.data.pinned}
                                onCheckedChange={(checked) =>
                                    form.setData('pinned', checked === true)
                                }
                            />
                            Pin to the top
                        </label>
                        <ComposerSendButton
                            label="Post note"
                            processing={form.processing}
                            disabled={form.data.body.trim() === ''}
                        />
                    </>
                }
            >
                <textarea
                    value={form.data.body}
                    onChange={(event) =>
                        form.setData('body', event.target.value)
                    }
                    onKeyDown={submitOnModEnter}
                    aria-label="Post a note for everyone on the project"
                    placeholder="Post a note everyone on the project should see"
                    rows={2}
                    className={COMPOSER_TEXTAREA_CLASS}
                />
            </ComposerBox>
            <InputError message={form.errors.body} className="mt-1.5" />
        </form>
    );
}
