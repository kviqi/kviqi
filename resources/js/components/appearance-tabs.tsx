import { Monitor, Moon, Sun } from 'lucide-react';
import { SegmentedControl } from '@/components/segmented-control';
import type { ISegmentedControlOption } from '@/components/segmented-control';
import type { Appearance } from '@/hooks/use-appearance';
import { useAppearance } from '@/hooks/use-appearance';

const APPEARANCE_OPTIONS: ISegmentedControlOption<Appearance>[] = [
    { value: 'light', icon: Sun, label: 'Light' },
    { value: 'dark', icon: Moon, label: 'Dark' },
    { value: 'system', icon: Monitor, label: 'System' },
];

export interface IAppearanceTabsProps {
    /** The id of the label that names the switch. */
    labelledBy?: string;
}

/** Light, dark or follow the system. Saves as you pick. */
export default function AppearanceTabs({ labelledBy }: IAppearanceTabsProps) {
    const { appearance, updateAppearance } = useAppearance();

    return (
        <SegmentedControl
            value={appearance}
            options={APPEARANCE_OPTIONS}
            onChange={updateAppearance}
            aria-labelledby={labelledBy}
            aria-label={labelledBy ? undefined : 'Theme'}
        />
    );
}
