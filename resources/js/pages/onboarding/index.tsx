import { Form, Head, router } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

type StackInvite = {
    id: number;
    email: string;
    stack: {
        name: string;
        public_id: string;
    };
    invited_by_name: string;
    expires_at: string;
};

export interface IOnboardingPageProps {
    invites: StackInvite[];
    /** False on an invite-only server, where only invites lead in. */
    can_create_stack: boolean;
}

export function OnboardingPage({
    invites,
    can_create_stack: canCreateStack,
}: IOnboardingPageProps) {
    const handleAcceptInvite = (inviteId: number) => {
        router.post(`/onboarding/invites/${inviteId}/accept`);
    };

    return (
        <>
            <Head title="Choose workspace" />
            <div className="mx-auto flex w-full max-w-lg flex-col gap-8 p-6">
                <div>
                    <h1 className="text-2xl font-semibold">Join a workspace</h1>
                    <p className="mt-2 text-sm text-muted-foreground">
                        {canCreateStack
                            ? 'Accept an invitation or create a new workspace.'
                            : 'Accept an invitation to join your team.'}
                    </p>
                </div>

                {invites.length > 0 && (
                    <div className="flex flex-col gap-3">
                        <h2 className="text-sm font-medium">
                            Pending invitations
                        </h2>
                        {invites.map((invite) => (
                            <div
                                key={invite.id}
                                className="flex items-center justify-between rounded-lg border p-4"
                            >
                                <div>
                                    <p className="font-medium">
                                        {invite.stack.name}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        Invited by {invite.invited_by_name}
                                    </p>
                                </div>
                                <Button
                                    type="button"
                                    onClick={() =>
                                        handleAcceptInvite(invite.id)
                                    }
                                >
                                    Accept
                                </Button>
                            </div>
                        ))}
                    </div>
                )}

                {!canCreateStack && invites.length === 0 && (
                    <p className="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                        No invitations yet. Ask someone on your team to invite
                        you, then reload this page.
                    </p>
                )}

                {canCreateStack && (
                    <div className="flex flex-col gap-4 rounded-lg border p-4">
                        <h2 className="text-sm font-medium">
                            Create a new workspace
                        </h2>
                        <Form
                            action="/onboarding/stack"
                            method="post"
                            disableWhileProcessing
                            className="flex flex-col gap-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="stack_name">
                                            Workspace name
                                        </Label>
                                        <Input
                                            id="stack_name"
                                            name="stack_name"
                                            required
                                            placeholder="Acme Planning"
                                        />
                                        <InputError
                                            message={errors.stack_name}
                                        />
                                    </div>
                                    <Button type="submit" disabled={processing}>
                                        {processing && <Spinner />}
                                        Create workspace
                                    </Button>
                                </>
                            )}
                        </Form>
                    </div>
                )}
            </div>
        </>
    );
}

export default OnboardingPage;

OnboardingPage.layout = {
    title: 'Workspace onboarding',
    description: 'Join or create a workspace to continue',
};
