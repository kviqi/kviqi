import { UserPlus } from 'lucide-react';
import { useState } from 'react';
import { AddMembersForm } from '@/components/inbox/add-members-form';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useLazyPageProp } from '@/hooks/use-lazy-page-prop';
import { conversationHeading } from '@/lib/conversation-helpers';
import type {
    TConversationData,
    TStackUserData,
} from '@/lib/conversation-helpers';
import { cn } from '@/lib/utils';

export interface IAddMembersButtonProps {
    conversation: TConversationData;
    /** `header` is "Add people" in the conversation's header; `section` a small "Add". */
    variant: 'header' | 'section';
}

/**
 * Opens the Add people dialog, loading the people in the stack, to add them
 * to a chat or channel.
 */
export function AddMembersButton({
    conversation,
    variant,
}: IAddMembersButtonProps) {
    const [isOpen, setIsOpen] = useState(false);
    const { value: people, load } = useLazyPageProp<TStackUserData[]>('people');
    const isHeader = variant === 'header';

    const open = (): void => {
        load();
        setIsOpen(true);
    };

    return (
        <>
            <Button
                type="button"
                variant="outline"
                size={isHeader ? 'default' : 'sm'}
                onClick={open}
                aria-label="Add people"
                className={cn(
                    isHeader
                        ? 'min-h-11 rounded-lg md:min-h-9'
                        : 'h-7 rounded-md px-2 text-xs',
                )}
            >
                {isHeader ? (
                    <>
                        <UserPlus aria-hidden className="sm:hidden" />
                        <span className="max-sm:sr-only">Add people</span>
                    </>
                ) : (
                    'Add'
                )}
            </Button>
            <Dialog open={isOpen} onOpenChange={setIsOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            Add people to {conversationHeading(conversation)}
                        </DialogTitle>
                        <DialogDescription>
                            They see the whole history once added.
                        </DialogDescription>
                    </DialogHeader>
                    {isOpen ? (
                        <AddMembersForm
                            conversation={conversation}
                            people={people}
                            onClose={() => setIsOpen(false)}
                        />
                    ) : null}
                </DialogContent>
            </Dialog>
        </>
    );
}
