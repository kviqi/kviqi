import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import type { TContainerData } from '@/components/containers/types';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { unwrapDataList } from '@/lib/container-task-board-query';
import { update } from '@/routes/containers';

interface IStackUser {
    name: string;
    email: string;
}

interface IContainerSettingsPageProps {
    container: TContainerData;
    stack_users: IStackUser[] | { data: IStackUser[] };
}

const textareaClassName =
    'border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring flex min-h-[80px] w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-hidden disabled:cursor-not-allowed disabled:opacity-50';

export default function ContainerSettings(props: IContainerSettingsPageProps) {
    const { container } = props;

    return (
        <ContainerSettingsForm
            key={`${container.public_id}:${container.visibility}:${container.show_description}:${container.show_done_by_default}:${container.name}`}
            {...props}
        />
    );
}

function ContainerSettingsForm({
    container,
    stack_users: stackUsers,
}: IContainerSettingsPageProps) {
    const [visibility, setVisibility] = useState(container.visibility);
    const members = unwrapDataList(container.users);
    const people = unwrapDataList(stackUsers);
    const invitedEmails = new Set(members.map((member) => member.email));

    return (
        <>
            <Head title={`${container.name} settings`} />
            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Settings"
                    description="Name, description, and who can open this container."
                />
                <Form
                    {...update.form(container.public_id)}
                    disableWhileProcessing
                    onSuccess={() => toast.success('Container settings saved')}
                    className="space-y-8"
                >
                    {({ processing, errors }) => (
                        <>
                            <input
                                type="hidden"
                                name="status_set_key"
                                value={container.status_set.key}
                            />
                            <input
                                type="hidden"
                                name="start_date"
                                value={container.start_date ?? ''}
                            />
                            <input
                                type="hidden"
                                name="end_date"
                                value={container.end_date ?? ''}
                            />

                            <div className="grid gap-2">
                                <Label htmlFor="container-name">Name</Label>
                                <Input
                                    id="container-name"
                                    name="name"
                                    defaultValue={container.name}
                                    required
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="container-description">
                                    Description
                                </Label>
                                <textarea
                                    id="container-description"
                                    name="description"
                                    rows={4}
                                    defaultValue={container.description ?? ''}
                                    className={textareaClassName}
                                />
                                <InputError message={errors.description} />
                                <label className="flex items-center gap-2 text-sm">
                                    <input
                                        type="hidden"
                                        name="show_description"
                                        value="0"
                                    />
                                    <input
                                        type="checkbox"
                                        name="show_description"
                                        value="1"
                                        defaultChecked={
                                            container.show_description
                                        }
                                        className="size-4 rounded border-input"
                                    />
                                    Show this description at the top of the
                                    container page
                                </label>
                                <InputError message={errors.show_description} />
                            </div>

                            <div className="grid gap-2">
                                <label className="flex items-start gap-2 text-sm">
                                    <input
                                        type="hidden"
                                        name="show_done_by_default"
                                        value="0"
                                    />
                                    <input
                                        type="checkbox"
                                        name="show_done_by_default"
                                        value="1"
                                        defaultChecked={
                                            container.show_done_by_default
                                        }
                                        className="mt-0.5 size-4 rounded border-input"
                                    />
                                    <span>
                                        Show done tasks by default
                                        <span className="block text-muted-foreground">
                                            For everyone who opens this
                                            container. They can still hide them
                                            with Show done.
                                        </span>
                                    </span>
                                </label>
                                <InputError
                                    message={errors.show_done_by_default}
                                />
                            </div>

                            <fieldset className="grid gap-3">
                                <legend className="text-sm font-medium">
                                    Who can see this
                                </legend>
                                <label className="flex items-start gap-2 text-sm">
                                    <input
                                        type="radio"
                                        name="visibility"
                                        value="stack"
                                        checked={visibility === 'stack'}
                                        onChange={() => setVisibility('stack')}
                                        className="mt-1"
                                    />
                                    <span>
                                        Everyone in this stack
                                        <span className="block text-muted-foreground">
                                            Any person in the stack can open
                                            this container.
                                        </span>
                                    </span>
                                </label>
                                <label className="flex items-start gap-2 text-sm">
                                    <input
                                        type="radio"
                                        name="visibility"
                                        value="invited"
                                        checked={visibility === 'invited'}
                                        onChange={() =>
                                            setVisibility('invited')
                                        }
                                        className="mt-1"
                                    />
                                    <span>
                                        Only invited people
                                        <span className="block text-muted-foreground">
                                            Stack admins can still open it.
                                            Everyone else needs an invite.
                                        </span>
                                    </span>
                                </label>
                                <InputError message={errors.visibility} />

                                {visibility === 'invited' ? (
                                    <div className="grid gap-2 rounded-md border border-border p-3">
                                        <input
                                            type="hidden"
                                            name="sync_users"
                                            value="1"
                                        />
                                        <p className="text-sm font-medium">
                                            Invited people
                                        </p>
                                        {people.length > 0 ? (
                                            people.map((person) => (
                                                <label
                                                    key={person.email}
                                                    className="flex items-center gap-2 text-sm"
                                                >
                                                    <input
                                                        type="checkbox"
                                                        name="user_emails[]"
                                                        value={person.email}
                                                        defaultChecked={invitedEmails.has(
                                                            person.email,
                                                        )}
                                                        className="size-4 rounded border-input"
                                                    />
                                                    <span>
                                                        {person.name}
                                                        <span className="text-muted-foreground">
                                                            {' '}
                                                            · {person.email}
                                                        </span>
                                                    </span>
                                                </label>
                                            ))
                                        ) : (
                                            <p className="text-sm text-muted-foreground">
                                                Nobody else is in this stack
                                                yet.
                                            </p>
                                        )}
                                        <InputError
                                            message={errors.user_emails}
                                        />
                                    </div>
                                ) : (
                                    <input
                                        type="hidden"
                                        name="sync_users"
                                        value="0"
                                    />
                                )}
                            </fieldset>

                            <Button type="submit" disabled={processing}>
                                {processing ? <Spinner /> : null}
                                Save settings
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
