import { SegmentedControl } from '@/components/segmented-control';
import { SwitchTrack } from '@/components/ui/switch-track';
import { ROUTINE_PERMISSION_LABELS } from '@/lib/routines';
import type { IRoutineActionOption } from '@/lib/routines';

type TRoutinePermission = App.Enums.RoutinePermission;

type TOnPermission = Exclude<TRoutinePermission, 'off'>;

const ON_OPTIONS = (['ask_first', 'do_it'] as const).map(
    (value: TOnPermission) => ({
        value,
        label: ROUTINE_PERMISSION_LABELS[value],
    }),
);

export interface IRoutineActionRowProps {
    option: IRoutineActionOption;
    value: TRoutinePermission;
    onChange(value: TRoutinePermission): void;
    /** Why it can't be turned on, such as having no scope. */
    disabledReason?: string | null;
}

/**
 * One thing a routine may do: off, or on as Ask first (an approval card for
 * you) or Do it (done straight away). Turning it on starts at Ask first.
 */
export function RoutineActionRow({
    option,
    value,
    onChange,
    disabledReason = null,
}: IRoutineActionRowProps) {
    const isOn = value !== 'off';
    const isDisabled = disabledReason !== null && !isOn;
    const hintId = `routine-action-${option.action}-hint`;

    return (
        <div className="grid gap-2 border-t border-border/60 py-2.5 first:border-t-0 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center sm:gap-3">
            <button
                type="button"
                role="switch"
                aria-checked={isOn}
                aria-describedby={hintId}
                disabled={isDisabled}
                onClick={() => onChange(isOn ? 'off' : 'ask_first')}
                className="flex min-h-11 items-center gap-3 rounded-[7px] text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50 sm:min-h-9"
            >
                <SwitchTrack checked={isOn} />
                <span className="min-w-0">
                    <span className="block text-sm font-semibold">
                        {option.label}
                    </span>
                    <span
                        id={hintId}
                        className="block text-[12.5px] text-muted-foreground"
                    >
                        {isDisabled ? disabledReason : option.description}
                    </span>
                </span>
            </button>
            {isOn ? (
                <SegmentedControl
                    size="sm"
                    aria-label={`${option.label}: how`}
                    value={value as TOnPermission}
                    options={ON_OPTIONS}
                    onChange={onChange}
                />
            ) : null}
        </div>
    );
}
