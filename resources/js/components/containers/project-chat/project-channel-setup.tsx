import { Form, useForm } from '@inertiajs/react';
import type { TContainerData } from '@/components/containers/types';
import { ChannelFormFields } from '@/components/inbox/channel-form-fields';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    store as storeProjectChannel,
    update as linkProjectChannel,
} from '@/routes/containers/channel';

interface IProjectChannelSetupProps {
    container: TContainerData;
    /** The channels the viewer is in that belong to no project. */
    linkableChannels: { public_id: string; name: string }[];
}

/**
 * The Chat tab of a project with no channel yet: make one with the
 * project's people in it, or show a channel you are already in.
 */
export function ProjectChannelSetup({
    container,
    linkableChannels,
}: IProjectChannelSetupProps) {
    const linkForm = useForm({ channel_public_id: '' });

    return (
        <div className="mt-6 flex max-w-xl flex-col gap-8">
            <div>
                <h2 className="text-base font-semibold">
                    Give this project a channel
                </h2>
                <p className="mt-1 text-sm text-muted-foreground">
                    It shows here, and in everyone's Messages. The project's
                    people are added. Tag an agent in it and the agent can look
                    up this project.
                </p>
            </div>

            <Form
                {...storeProjectChannel.form(container.public_id)}
                disableWhileProcessing
                className="grid gap-3.5"
            >
                {({ processing, errors }) => (
                    <>
                        <ChannelFormFields
                            defaults={{
                                name: container.name,
                                description: null,
                                // An invited-only project gets a channel only its people see.
                                visibility:
                                    container.visibility === 'stack'
                                        ? 'public'
                                        : 'private',
                            }}
                            errors={errors}
                        />
                        <Button
                            type="submit"
                            disabled={processing}
                            className="justify-self-start"
                        >
                            Create channel
                        </Button>
                    </>
                )}
            </Form>

            {linkableChannels.length > 0 ? (
                <form
                    className="flex flex-col gap-2"
                    onSubmit={(event) => {
                        event.preventDefault();
                        linkForm.put(
                            linkProjectChannel.url(container.public_id),
                        );
                    }}
                >
                    <Label htmlFor="project-channel-existing">
                        Or use a channel you are in
                    </Label>
                    <div className="flex flex-wrap gap-2">
                        <Select
                            value={linkForm.data.channel_public_id}
                            onValueChange={(value) =>
                                linkForm.setData('channel_public_id', value)
                            }
                        >
                            <SelectTrigger
                                id="project-channel-existing"
                                className="min-w-0 flex-1"
                            >
                                <SelectValue placeholder="Pick a channel" />
                            </SelectTrigger>
                            <SelectContent>
                                {linkableChannels.map((channel) => (
                                    <SelectItem
                                        key={channel.public_id}
                                        value={channel.public_id}
                                    >
                                        #{channel.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={
                                linkForm.data.channel_public_id === '' ||
                                linkForm.processing
                            }
                        >
                            Use this channel
                        </Button>
                    </div>
                    <InputError message={linkForm.errors.channel_public_id} />
                </form>
            ) : null}
        </div>
    );
}
