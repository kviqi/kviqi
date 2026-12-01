import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import {
    REMIND_PRESETS,
    remindPresetDate,
    remindPresetHint,
} from '@/lib/message-reminders';

export interface IRemindPresetMenuItemsProps {
    onPick(at: Date): void;
}

/** "Remind me later" times, for a todo or a message, each with when it goes off. */
export function RemindPresetMenuItems({ onPick }: IRemindPresetMenuItemsProps) {
    return (
        <>
            {REMIND_PRESETS.map(({ preset, label }) => (
                <DropdownMenuItem
                    key={preset}
                    onSelect={() => onPick(remindPresetDate(preset))}
                    className="min-h-11 justify-between gap-6 md:min-h-9"
                >
                    <span>{label}</span>
                    <span
                        suppressHydrationWarning
                        className="text-xs text-muted-foreground"
                    >
                        {remindPresetHint(preset)}
                    </span>
                </DropdownMenuItem>
            ))}
        </>
    );
}
