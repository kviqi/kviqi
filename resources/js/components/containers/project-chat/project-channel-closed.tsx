import { useForm } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { join as joinProjectChannel } from '@/routes/containers/channel';

interface IProjectChannelClosedProps {
    containerPublicId: string;
    channel: App.Actions.Container.Data.ProjectChannelData;
}

/** The project's channel for someone not in it: join a public one, or ask to be added to a private one. */
export function ProjectChannelClosed({
    containerPublicId,
    channel,
}: IProjectChannelClosedProps) {
    const joinForm = useForm({});

    if (channel.visibility === 'private') {
        return (
            <p className="mt-6 flex items-center gap-2 text-sm text-muted-foreground">
                <Lock aria-hidden className="size-4" />#{channel.name} is
                private. Ask someone in it to add you.
            </p>
        );
    }

    return (
        <div className="mt-6 flex flex-col items-start gap-3">
            <p className="text-sm text-muted-foreground">
                This project talks in #{channel.name}. You are not in it yet.
            </p>
            <Button
                disabled={joinForm.processing}
                onClick={() =>
                    joinForm.post(joinProjectChannel.url(containerPublicId))
                }
            >
                Join #{channel.name}
            </Button>
        </div>
    );
}
