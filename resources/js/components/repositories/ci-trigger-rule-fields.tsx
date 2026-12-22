import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { SwitchTrack } from '@/components/ui/switch-track';

export interface ICiTriggerRuleFieldsProps {
    defaultBranch: string;
    defaultWorkflowName: string;
    defaultMaxRunsPerHour: number;
    enabled: boolean;
    errors: Record<string, string | undefined>;
    onEnabledChange(enabled: boolean): void;
}

export function CiTriggerRuleFields({
    defaultBranch,
    defaultWorkflowName,
    defaultMaxRunsPerHour,
    enabled,
    errors,
    onEnabledChange,
}: ICiTriggerRuleFieldsProps) {
    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor="ci-trigger-branch">Branch</Label>
                <Input
                    id="ci-trigger-branch"
                    name="branch"
                    defaultValue={defaultBranch}
                    placeholder="main"
                    required
                    autoComplete="off"
                />
                <InputError message={errors.branch} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="ci-trigger-workflow">
                    Workflow name (optional)
                </Label>
                <Input
                    id="ci-trigger-workflow"
                    name="workflow_name"
                    defaultValue={defaultWorkflowName}
                    placeholder="Any workflow (e.g. CI)"
                    autoComplete="off"
                />
                <InputError message={errors.workflow_name} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="ci-trigger-rate-limit">Max runs per hour</Label>
                <Input
                    id="ci-trigger-rate-limit"
                    name="max_runs_per_hour"
                    type="number"
                    min={1}
                    max={100}
                    defaultValue={defaultMaxRunsPerHour}
                    required
                />
                <InputError message={errors.max_runs_per_hour} />
            </div>

            <div className="flex items-center justify-between rounded-md border border-border px-3 py-2">
                <span
                    id="ci-trigger-enabled-label"
                    className="text-sm font-medium"
                >
                    Active
                </span>
                <button
                    type="button"
                    role="switch"
                    aria-checked={enabled}
                    aria-labelledby="ci-trigger-enabled-label"
                    onClick={() => onEnabledChange(!enabled)}
                    className="flex min-h-9 items-center gap-2 rounded-[7px] px-2 text-sm text-foreground/80 transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <SwitchTrack checked={enabled} />
                    {enabled ? 'On' : 'Off'}
                </button>
            </div>
        </>
    );
}
