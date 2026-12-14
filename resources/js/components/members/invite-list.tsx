import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { destroy as destroyInvite } from '@/routes/members/invites';

type TStackInviteData = App.Actions.Stack.Data.StackInviteData;

export interface IInviteListProps {
    invites: TStackInviteData[];
}

/** Invites not accepted yet, each with a way to cancel it. */
export function InviteList({ invites }: IInviteListProps) {
    if (invites.length === 0) {
        return (
            <p className="text-[13px] text-muted-foreground">
                No invites waiting.
            </p>
        );
    }

    const cancel = (invite: TStackInviteData): void => {
        router.delete(destroyInvite.url(invite.id), {
            preserveScroll: true,
            onSuccess: () => toast.success('Invite cancelled'),
            onError: () => toast.error('The invite was not cancelled'),
        });
    };

    return (
        <ul className="divide-y divide-border rounded-lg border">
            {invites.map((invite) => (
                <li
                    key={invite.id}
                    className="flex min-h-11 items-center justify-between gap-4 px-3 py-2.5"
                >
                    <div className="min-w-0 space-y-0.5">
                        <div className="flex items-center gap-2">
                            <span className="truncate text-sm font-medium">
                                {invite.email}
                            </span>
                            {invite.stack_role === 'admin' ? (
                                <Badge variant="outline">Admin</Badge>
                            ) : null}
                            {invite.stack_role === 'guest' ? (
                                <Badge variant="outline">Guest</Badge>
                            ) : null}
                        </div>
                        <p className="text-xs text-muted-foreground">
                            Invited by {invite.invited_by_name}
                        </p>
                    </div>
                    <Button
                        variant="outline"
                        className="min-h-11 sm:min-h-9"
                        onClick={() => cancel(invite)}
                    >
                        Cancel
                    </Button>
                </li>
            ))}
        </ul>
    );
}
