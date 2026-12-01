import { router } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { MemberChipsInput } from '@/components/inbox/member-chips-input';
import {
    PeoplePickerList,
    PersonPickerOption,
} from '@/components/inbox/people-picker-list';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { CONVERSATION_CHANGE_PROPS } from '@/lib/conversation-helpers';
import type {
    TConversationData,
    TStackUserData,
} from '@/lib/conversation-helpers';
import { plural } from '@/lib/plural';
import { store as storeMembers } from '@/routes/inbox/members';

export interface IAddMembersFormProps {
    conversation: TConversationData;
    /** The other people in the stack; undefined while loading. */
    people: TStackUserData[] | undefined;
    onClose(): void;
}

/**
 * Picks people to add, as chips above the list. People already in it show
 * "Already in" and can't be picked.
 */
export function AddMembersForm({
    conversation,
    people,
    onClose,
}: IAddMembersFormProps) {
    const [query, setQuery] = useState('');
    const [selected, setSelected] = useState<TStackUserData[]>([]);
    const [isAdding, setIsAdding] = useState(false);
    const [error, setError] = useState<string | undefined>();
    const memberEmails = new Set(
        conversation.participants.map((participant) => participant.email),
    );
    const isSelected = (person: TStackUserData): boolean =>
        selected.some((picked) => picked.email === person.email);

    const toggle = (person: TStackUserData): void => {
        setSelected((current) =>
            isSelected(person)
                ? current.filter((picked) => picked.email !== person.email)
                : [...current, person],
        );
        setQuery('');
    };

    const add = (): void => {
        router.post(
            storeMembers.url(conversation.public_id),
            { emails: selected.map((person) => person.email) },
            {
                only: CONVERSATION_CHANGE_PROPS,
                preserveScroll: true,
                onStart: () => setIsAdding(true),
                onSuccess: () => {
                    toast.success(
                        `Added ${plural(selected.length, 'person', 'people')}`,
                    );
                    onClose();
                },
                onError: (errors) => {
                    setError(Object.values(errors)[0]);
                    toast.error('No one was added');
                },
                onFinish: () => setIsAdding(false),
            },
        );
    };

    const renderPerson = (person: TStackUserData) => {
        const isMember = memberEmails.has(person.email);
        const isPicked = !isMember && isSelected(person);

        return (
            <PersonPickerOption
                person={person}
                onClick={() => toggle(person)}
                isSelected={isMember ? undefined : isPicked}
                disabled={isMember || isAdding}
                trailing={
                    isMember ? (
                        <span className="text-[12.5px] text-muted-foreground">
                            Already in
                        </span>
                    ) : isPicked ? (
                        <Check className="size-4 text-primary" aria-hidden />
                    ) : null
                }
            />
        );
    };

    return (
        <>
            <div className="grid gap-1.5">
                <MemberChipsInput
                    selected={selected}
                    query={query}
                    onQueryChange={setQuery}
                    onRemove={toggle}
                />
                <PeoplePickerList
                    people={people}
                    query={query}
                    renderPerson={renderPerson}
                />
                <InputError message={error} />
            </div>
            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    onClick={onClose}
                    disabled={isAdding}
                >
                    Cancel
                </Button>
                <Button
                    type="button"
                    onClick={add}
                    disabled={isAdding || selected.length === 0}
                >
                    {isAdding ? <Spinner /> : null}
                    {selected.length === 0
                        ? 'Add people'
                        : `Add ${plural(selected.length, 'person', 'people')}`}
                </Button>
            </DialogFooter>
        </>
    );
}
