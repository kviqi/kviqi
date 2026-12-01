export const SPRINT_POINT_OPTIONS = [
    '0',
    '1',
    '2',
    '3',
    '5',
    '8',
    '13',
    '20',
    '40',
    '100',
] as const;

export type TSprintPointOption = (typeof SPRINT_POINT_OPTIONS)[number];

const sprintPointOptionSet = new Set<string>(SPRINT_POINT_OPTIONS);

export function sprintPointsToFormValue(sprintPoints: number | null): string {
    if (sprintPoints === null) {
        return 'none';
    }

    return sprintPoints.toString();
}

export function buildSprintPointSelectOptions(
    currentValue: string,
): Array<{ value: string; label: string }> {
    const options: Array<{ value: string; label: string }> = [
        { value: 'none', label: '—' },
        ...SPRINT_POINT_OPTIONS.map((value) => ({ value, label: value })),
    ];

    if (
        currentValue !== 'none' &&
        currentValue !== '' &&
        !sprintPointOptionSet.has(currentValue)
    ) {
        options.push({ value: currentValue, label: currentValue });
    }

    return options;
}

export function parseSprintPointsFormValue(value: string): number | null {
    if (value === '' || value === 'none') {
        return null;
    }

    const parsed = Number.parseFloat(value);

    return Number.isNaN(parsed) ? null : parsed;
}
