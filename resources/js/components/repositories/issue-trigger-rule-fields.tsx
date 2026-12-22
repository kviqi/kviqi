import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { SwitchTrack } from '@/components/ui/switch-track';

export interface IIssueTriggerRuleFieldsProps {
    defaultLabel: string;
    defaultMaxRunsPerHour: number;
    enabled: boolean;
    errors: Record<string, string | undefined>;
    onEnabledChange(enabled: boolean): void;
}

export function IssueTriggerRuleFields({
    defaultLabel,
    defaultMaxRunsPerHour,
    enabled,
    errors,
    onEnabledChange,
}: IIssueTriggerRuleFieldsProps) {
    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor="trigger-label">GitHub label</Label>
                <Input
                    id="trigger-label"
                    name="label"
                    defaultValue={defaultLabel}
                    placeholder="kviqi"
                    required
                    autoComplete="off"
                />
                <InputError message={errors.label} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="trigger-rate-limit">Max runs per hour</Label>
                <Input
                    id="trigger-rate-limit"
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
                    id="trigger-enabled-label"
                    className="text-sm font-medium"
                >
                    Active
                </span>
                <button
                    type="button"
                    role="switch"
                    aria-checked={enabled}
                    aria-labelledby="trigger-enabled-label"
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
