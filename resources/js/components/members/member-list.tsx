import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { StackRoleSelect } from '@/components/members/stack-role-select';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { destroy as destroyMember } from '@/routes/members';
import { update as updateMemberRole } from '@/routes/members/role';

type TStackUserData = App.Actions.Stack.Data.StackUserData;

export interface IMemberListProps {
    members: TStackUserData[];
}

/** Shows the first validation error of a failed request as a toast. */
function toastFirstError(
    errors: Record<string, string>,
    fallback: string,
): void {
    toast.error(Object.values(errors)[0] ?? fallback);
}

/** The people in the stack, each with their role and a way to remove them. */
export function MemberList({ members }: IMemberListProps) {
    const { auth } = usePage().props;
    const [removing, setRemoving] = useState<TStackUserData | null>(null);
    const [isRemoving, setIsRemoving] = useState(false);

    const changeRole = (
        member: TStackUserData,
        stackRole: App.Enums.StackRole,
    ): void => {
        router.put(
            updateMemberRole.url(),
            { email: member.email, stack_role: stackRole },
            {
                preserveScroll: true,
                only: ['members'],
                onSuccess: () =>
                    toast.success(
                        `${member.name} is now ${{ admin: 'an admin', member: 'a member', guest: 'a guest' }[stackRole]}`,
                    ),
                onError: (errors) =>
                    toastFirstError(errors, 'The role was not changed'),
            },
        );
    };

    const remove = (): void => {
        if (removing === null) {
            return;
        }

        router.delete(destroyMember.url(), {
            data: { email: removing.email },
            preserveScroll: true,
            only: ['members'],
            onStart: () => setIsRemoving(true),
            onSuccess: () => {
                toast.success(`${removing.name} was removed`);
                setRemoving(null);
            },
            onError: (errors) =>
                toastFirstError(errors, 'They were not removed'),
            onFinish: () => setIsRemoving(false),
        });
    };

    return (
        <>
            <ul className="divide-y divide-border rounded-lg border">
                {members.map((member) => {
                    const isYou = member.email === auth.user.email;

                    return (
                        <li
                            key={member.email}
                            className="flex min-h-11 flex-wrap items-center justify-between gap-x-4 gap-y-2 px-3 py-2.5"
                        >
                            <div className="min-w-0 space-y-0.5">
                                <div className="flex items-center gap-2">
                                    <span className="truncate text-sm font-medium">
                                        {member.name}
                                    </span>
                                    {isYou ? (
                                        <Badge variant="outline">You</Badge>
                                    ) : null}
                                </div>
                                <p className="truncate text-xs text-muted-foreground">
                                    {member.email}
                                </p>
                            </div>
                            <div className="flex items-center gap-2">
                                <StackRoleSelect
                                    aria-label={`Role for ${member.name}`}
                                    value={member.stack_role}
                                    onChange={(stackRole) =>
                                        changeRole(member, stackRole)
                                    }
                                    className="w-28"
                                />
                                {isYou ? null : (
                                    <Button
                                        variant="outline"
                                        className="min-h-11 sm:min-h-9"
                                        onClick={() => setRemoving(member)}
                                    >
                                        Remove
                                    </Button>
                                )}
                            </div>
                        </li>
                    );
                })}
            </ul>

            <ConfirmDestructiveDialog
                open={removing !== null}
                title={`Remove ${removing?.name ?? 'this person'}?`}
                description="They are signed out everywhere, their own machines and personal agents stop, and they come off their projects and tasks. The tasks and comments they wrote stay. To come back they need a new invite."
                confirmLabel="Remove"
                isProcessing={isRemoving}
                onOpenChange={(open) => {
                    if (!open) {
                        setRemoving(null);
                    }
                }}
                onConfirm={remove}
            />
        </>
    );
}
