export const STATUS_COLOR_PRESETS = [
    '#6B7280',
    '#EF4444',
    '#F97316',
    '#EAB308',
    '#84CC16',
    '#22C55E',
    '#14B8A6',
    '#06B6D4',
    '#3B82F6',
    '#6366F1',
    '#A855F7',
    '#EC4899',
] as const;

export const DEFAULT_STATUS_COLOR = STATUS_COLOR_PRESETS[0];

export function statusColorChoices(current: string | null): string[] {
    const normalized = current?.toUpperCase() ?? null;

    if (
        normalized === null ||
        STATUS_COLOR_PRESETS.includes(
            normalized as (typeof STATUS_COLOR_PRESETS)[number],
        )
    ) {
        return [...STATUS_COLOR_PRESETS];
    }

    return [normalized, ...STATUS_COLOR_PRESETS];
}
