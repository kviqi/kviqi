import { Link } from '@inertiajs/react';
import { AppearanceAccentSwatches } from '@/components/appearance-accent-swatches';
import AppearanceTabs from '@/components/appearance-tabs';
import { AccentPreview } from '@/components/settings/accent-preview';
import { SettingsCard, SettingsRow } from '@/components/settings/settings-card';
import { edit as editAppearance } from '@/routes/appearance';

export interface IAppearanceCardProps {
    /** Links to the Appearance page, for the copy on the profile page. */
    showAllSettingsLink?: boolean;
}

/**
 * Theme and accent. Each pick is saved on this device straight away, so the
 * card has no Save button.
 */
export function AppearanceCard({
    showAllSettingsLink = false,
}: IAppearanceCardProps) {
    return (
        <SettingsCard
            title="Appearance"
            description="Saved on this device as you pick."
            action={
                showAllSettingsLink ? (
                    <Link
                        href={editAppearance()}
                        className="inline-flex min-h-11 items-center rounded-md text-[13px] font-semibold text-primary outline-none hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50 sm:min-h-0 sm:pt-0.5"
                    >
                        All appearance settings
                    </Link>
                ) : null
            }
        >
            <SettingsRow label="Theme" labelId="appearance-theme-label">
                <AppearanceTabs labelledBy="appearance-theme-label" />
            </SettingsRow>
            <SettingsRow
                label="Accent"
                labelId="appearance-accent-label"
                hint="Buttons, focus rings and the active place in the panel"
            >
                <AppearanceAccentSwatches labelledBy="appearance-accent-label" />
                <AccentPreview />
            </SettingsRow>
        </SettingsCard>
    );
}
