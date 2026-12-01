export const HOURS_PER_WORK_DAY = 8;
export const HOURS_PER_WORK_WEEK = 40;

const MINUTES_PER_HOUR = 60;
const MINUTES_PER_WORK_DAY = HOURS_PER_WORK_DAY * MINUTES_PER_HOUR;
const MINUTES_PER_WORK_WEEK = HOURS_PER_WORK_WEEK * MINUTES_PER_HOUR;

const UNIT_PATTERN = /(\d+(?:\.\d+)?)\s*(weeks?|w|days?|d|hours?|h)\b/g;

export type TParseTimeEstimateResult =
    | { success: true; minutes: number | null }
    | { success: false; error: string };

export function parseTimeEstimateInput(
    value: string,
): TParseTimeEstimateResult {
    const trimmed = value.trim().toLowerCase();

    if (trimmed === '') {
        return { success: true, minutes: null };
    }

    const unitMatches = [...trimmed.matchAll(UNIT_PATTERN)];

    if (unitMatches.length > 0) {
        let consumedLength = 0;

        for (const match of unitMatches) {
            if (match.index === undefined) {
                continue;
            }

            consumedLength = Math.max(
                consumedLength,
                match.index + match[0].length,
            );
        }

        const remainder = trimmed.slice(consumedLength).trim();

        if (remainder !== '') {
            return {
                success: false,
                error: 'Use formats like 4 days, 1 week, 6h, or a plain number of hours.',
            };
        }

        const totalMinutes = unitMatches.reduce((total, match) => {
            return (
                total +
                unitTokenToMinutes(Number.parseFloat(match[1]), match[2])
            );
        }, 0);

        if (totalMinutes < 1) {
            return {
                success: false,
                error: 'Time estimate must be at least 1 hour.',
            };
        }

        return { success: true, minutes: Math.round(totalMinutes) };
    }

    if (/^\d+(?:\.\d+)?$/.test(trimmed)) {
        const hours = Number.parseFloat(trimmed);
        const minutes = Math.round(hours * MINUTES_PER_HOUR);

        if (minutes < 1) {
            return {
                success: false,
                error: 'Time estimate must be at least 1 hour.',
            };
        }

        return { success: true, minutes };
    }

    return {
        success: false,
        error: 'Use formats like 4 days, 1 week, 6h, or a plain number of hours.',
    };
}

export function minutesToTimeEstimateHours(
    minutes: number | null,
): number | null {
    if (minutes === null) {
        return null;
    }

    return minutes / MINUTES_PER_HOUR;
}

export function formatTimeEstimateHours(minutes: number | null): string {
    if (minutes === null) {
        return '—';
    }

    const hours = minutes / MINUTES_PER_HOUR;

    if (Number.isInteger(hours)) {
        return String(hours);
    }

    return hours.toFixed(1).replace(/\.0$/, '');
}

export function formatTimeEstimateFormValue(minutes: number | null): string {
    if (minutes === null) {
        return '';
    }

    return formatTimeEstimateHours(minutes);
}

export function normalizeTimeEstimateFormValue(value: string): string {
    const parsed = parseTimeEstimateInput(value);

    if (!parsed.success) {
        return value;
    }

    return formatTimeEstimateFormValue(parsed.minutes);
}

export function resolveTimeEstimateMinutes(
    value: string,
): number | null | 'invalid' {
    const parsed = parseTimeEstimateInput(value);

    if (!parsed.success) {
        return 'invalid';
    }

    return parsed.minutes;
}

export function areTimeEstimateFormValuesEqual(
    left: string,
    right: string,
): boolean {
    const leftMinutes = resolveTimeEstimateMinutes(left);
    const rightMinutes = resolveTimeEstimateMinutes(right);

    if (leftMinutes === 'invalid' || rightMinutes === 'invalid') {
        return left === right;
    }

    return leftMinutes === rightMinutes;
}

function unitTokenToMinutes(amount: number, unit: string): number {
    if (unit.startsWith('w')) {
        return amount * MINUTES_PER_WORK_WEEK;
    }

    if (unit.startsWith('d')) {
        return amount * MINUTES_PER_WORK_DAY;
    }

    return amount * MINUTES_PER_HOUR;
}
