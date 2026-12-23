import { router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { SettingsCard, SettingsRow } from '@/components/settings/settings-card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { minimumScore as updateMinimumScore } from '@/routes/greptile-settings';

const SCORE_OPTIONS = [
    { value: '5', label: '5/5 only' },
    { value: '4', label: '4/5 or higher' },
    { value: '3', label: '3/5 or higher' },
    { value: '2', label: '2/5 or higher' },
    { value: '1', label: 'Any score' },
];

export interface IGreptileMinimumScoreCardProps {
    minimumScore: number;
}

/** The lowest Greptile score that counts as ready to merge. Saves as soon as it is picked. */
export function GreptileMinimumScoreCard({
    minimumScore,
}: IGreptileMinimumScoreCardProps) {
    const [isSaving, setIsSaving] = useState(false);

    const handleChange = (value: string): void => {
        setIsSaving(true);

        router.put(
            updateMinimumScore.url(),
            { minimum_score: Number(value) },
            {
                preserveScroll: true,
                onError: () => toast.error('Could not save the score'),
                onFinish: () => setIsSaving(false),
            },
        );
    };

    return (
        <SettingsCard
            title="Ready to merge"
            description="What a pull request needs before a code review agent on Greptile approves it. Below this score, or with a P0 or P1 finding, the agent asks for changes."
        >
            <SettingsRow
                label="Greptile score"
                hint="Saved when you pick it"
                htmlFor="greptile-minimum-score"
            >
                <Select
                    value={String(minimumScore)}
                    disabled={isSaving}
                    onValueChange={handleChange}
                >
                    <SelectTrigger
                        id="greptile-minimum-score"
                        className="h-11 w-full rounded-lg sm:h-[38px]"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {SCORE_OPTIONS.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </SettingsRow>
        </SettingsCard>
    );
}
