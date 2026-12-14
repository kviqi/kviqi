import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import { StackRoleSelect } from '@/components/members/stack-role-select';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { store as storeInvite } from '@/routes/stack/invites';

/** Invites someone by email, as a member, an admin or a guest. */
export function InviteMemberForm() {
    const [role, setRole] = useState<App.Enums.StackRole>('member');

    return (
        <Form
            {...storeInvite.form()}
            options={{ preserveScroll: true }}
            disableWhileProcessing
            resetOnSuccess
            onSuccess={() => {
                setRole('member');
                toast.success('Invite sent');
            }}
            className="px-5 pb-5"
        >
            {({ processing, errors }) => (
                <>
                    <input type="hidden" name="stack_role" value={role} />
                    <div className="flex flex-col gap-2 sm:flex-row">
                        <Input
                            name="email"
                            type="email"
                            required
                            autoComplete="off"
                            placeholder="name@company.com"
                            aria-label="Email"
                            aria-invalid={errors.email ? true : undefined}
                            className="sm:flex-1"
                        />
                        <StackRoleSelect
                            aria-label="Role"
                            value={role}
                            onChange={setRole}
                            className="sm:w-32"
                        />
                        <Button
                            type="submit"
                            disabled={processing}
                            className="min-h-11 sm:min-h-9"
                        >
                            Invite
                        </Button>
                    </div>
                    <InputError className="mt-1.5" message={errors.email} />
                </>
            )}
        </Form>
    );
}
