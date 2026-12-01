import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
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
import type { IUseAgentRunsReturn } from '@/hooks/use-agent-runs';
import { useReportComposerDraft } from '@/hooks/use-composer-drafts';
import type { TAgentData } from '@/lib/agent-kinds';

export interface IAskAgentFormProps {
    agents: TAgentData[];
    isStarting: boolean;
    startRun: IUseAgentRunsReturn['startRun'];
    /** Shown first in the toolbar: the Comment / Ask an agent switch. */
    toolbarStart: ReactNode;
}

/**
 * Starts a run on this task: pick one of your agents and say what it should
 * do. Ctrl or Cmd with Enter sends.
 */
export function AskAgentForm({
    agents,
    isStarting,
    startRun,
    toolbarStart,
}: IAskAgentFormProps) {
    const [chosenAgentId, setChosenAgentId] = useState<string | null>(null);
    const [prompt, setPrompt] = useState('');
    const agent =
        agents.find((item) => item.public_id === chosenAgentId) ?? agents[0];
    const canSend = agent !== undefined && prompt.trim() !== '';

    useReportComposerDraft(prompt.trim() !== '');

    const handleSubmit = async (
        event: FormEvent<HTMLFormElement>,
    ): Promise<void> => {
        event.preventDefault();

        if (!canSend || isStarting) {
            return;
        }

        const started = await startRun({
            agent_public_id: agent.public_id,
            prompt: prompt.trim(),
        });

        if (started) {
            setPrompt('');
        }
    };

    return (
        <form onSubmit={(event) => void handleSubmit(event)}>
            <ComposerBox
                toolbar={
                    <>
                        {toolbarStart}
                        <Select
                            value={agent?.public_id ?? ''}
                            onValueChange={setChosenAgentId}
                        >
                            <SelectTrigger
                                aria-label="Agent"
                                className="h-[30px] max-w-44 gap-1.5 rounded-[7px] border-0 bg-transparent px-2 text-[13px] font-medium shadow-none hover:bg-muted data-[size=default]:h-[30px] dark:bg-transparent pointer-coarse:h-11"
                            >
                                <SelectValue placeholder="Pick an agent" />
                            </SelectTrigger>
                            <SelectContent className="z-[60]">
                                {agents.map((item) => (
                                    <SelectItem
                                        key={item.public_id}
                                        value={item.public_id}
                                    >
                                        {item.avatar_emoji ? (
                                            <span aria-hidden>
                                                {item.avatar_emoji}
                                            </span>
                                        ) : null}
                                        {item.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <ComposerSendButton
                            label="Ask the agent"
                            processing={isStarting}
                            disabled={!canSend}
                        />
                    </>
                }
            >
                <textarea
                    value={prompt}
                    aria-label={`What should ${agent?.name ?? 'the agent'} do?`}
                    onChange={(event) => setPrompt(event.target.value)}
                    onKeyDown={submitOnModEnter}
                    rows={2}
                    placeholder={`What should ${agent?.name ?? 'the agent'} do?`}
                    disabled={isStarting}
                    className={COMPOSER_TEXTAREA_CLASS}
                />
            </ComposerBox>
        </form>
    );
}
