import { Link, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import {
    COMPOSER_TEXTAREA_CLASS,
    ComposerBox,
    ComposerSendButton,
    submitOnModEnter,
} from '@/components/task-comments/composer-box';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { TAgentData } from '@/lib/agent-kinds';
import { index as agentsIndex } from '@/routes/agents';
import { store as storeProjectAsk } from '@/routes/containers/ask';

interface IProjectAskStartProps {
    containerPublicId: string;
    agents: TAgentData[];
}

/**
 * Asks one of your agents a question about the project, in a chat only you
 * and the agent are in.
 */
export function ProjectAskStart({
    containerPublicId,
    agents,
}: IProjectAskStartProps) {
    const form = useForm({
        agent_public_id: agents[0]?.public_id ?? '',
        body: '',
    });

    if (agents.length === 0) {
        return (
            <p className="mt-6 text-sm text-muted-foreground">
                You have no agent to ask yet.{' '}
                <Link href={agentsIndex()} className="font-medium underline">
                    Add an agent
                </Link>{' '}
                first.
            </p>
        );
    }

    return (
        <form
            className="mt-6 flex max-w-2xl flex-col gap-3"
            onSubmit={(event) => {
                event.preventDefault();
                form.post(storeProjectAsk.url(containerPublicId));
            }}
        >
            <div>
                <h2 className="text-base font-semibold">
                    Ask anything about this project
                </h2>
                <p className="mt-1 text-sm text-muted-foreground">
                    Only you and the agent see this chat. The agent can read the
                    project as you see it: its tasks and comments, notice board,
                    what changed lately, and its channel if you are in it.
                </p>
            </div>
            <Select
                value={form.data.agent_public_id}
                onValueChange={(value) =>
                    form.setData('agent_public_id', value)
                }
            >
                <SelectTrigger aria-label="Agent to ask" className="w-60">
                    <SelectValue placeholder="Pick an agent" />
                </SelectTrigger>
                <SelectContent>
                    {agents.map((agent) => (
                        <SelectItem
                            key={agent.public_id}
                            value={agent.public_id}
                        >
                            {agent.avatar_emoji ? `${agent.avatar_emoji} ` : ''}
                            {agent.name}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <InputError message={form.errors.agent_public_id} />
            <ComposerBox
                className="bg-card"
                toolbar={
                    <ComposerSendButton
                        label="Ask"
                        processing={form.processing}
                        disabled={form.data.body.trim() === ''}
                    />
                }
            >
                <textarea
                    value={form.data.body}
                    onChange={(event) =>
                        form.setData('body', event.target.value)
                    }
                    onKeyDown={submitOnModEnter}
                    aria-label="Your question"
                    placeholder="What is late, and what is blocking the release?"
                    rows={3}
                    className={COMPOSER_TEXTAREA_CLASS}
                />
            </ComposerBox>
            <InputError message={form.errors.body} />
        </form>
    );
}
