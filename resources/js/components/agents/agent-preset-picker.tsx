import { ChevronDown } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

type TPersonalityPresetsData =
    App.Actions.PersonalityPreset.Data.PersonalityPresetsData;

export interface IAgentPresetPickerProps {
    presets: TPersonalityPresetsData;
    /** Called with the preset's instructions when one is picked. */
    onPick(instructions: string): void;
}

/**
 * "Start from a preset": fills in the instructions from one of kviqi's
 * presets or the workspace's, which can then be changed.
 */
export function AgentPresetPicker({
    presets,
    onPick,
}: IAgentPresetPickerProps) {
    const groups = [
        { label: 'kviqi', presets: presets.built_in },
        { label: 'This workspace', presets: presets.workspace },
    ].filter((group) => group.presets.length > 0);

    if (groups.length === 0) {
        return null;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    className="text-[13px]"
                >
                    Start from a preset
                    <ChevronDown className="size-3.5" aria-hidden />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                {groups.map((group) => (
                    <DropdownMenuGroup key={group.label}>
                        <DropdownMenuLabel>{group.label}</DropdownMenuLabel>
                        {group.presets.map((preset) => (
                            <DropdownMenuItem
                                key={preset.public_id ?? preset.name}
                                onSelect={() => onPick(preset.instructions)}
                            >
                                {preset.name}
                            </DropdownMenuItem>
                        ))}
                    </DropdownMenuGroup>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
