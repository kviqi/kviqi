import { AgentFormFields } from '@/components/agents/agent-form-fields';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { TAgentData } from '@/lib/agent-kinds';

type TAgentRuntimeData = App.Actions.AgentRuntime.Data.AgentRuntimeData;

export interface IAgentFormDialogProps {
    agent: TAgentData | null;
    runtimes: TAgentRuntimeData[];
    presets: App.Actions.PersonalityPreset.Data.PersonalityPresetsData;
    open: boolean;
    onOpenChange(open: boolean): void;
}

export function AgentFormDialog({
    agent,
    runtimes,
    presets,
    open,
    onOpenChange,
}: IAgentFormDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="md:max-w-[860px]">
                <DialogHeader>
                    <DialogTitle>
                        {agent ? 'Edit agent' : 'Create agent'}
                    </DialogTitle>
                    <DialogDescription>
                        Your own worker. It runs on your machine, with your
                        tools.
                    </DialogDescription>
                </DialogHeader>
                <AgentFormFields
                    key={agent?.public_id ?? 'new'}
                    agent={agent}
                    runtimes={runtimes}
                    presets={presets}
                    onClose={() => onOpenChange(false)}
                />
            </DialogContent>
        </Dialog>
    );
}
