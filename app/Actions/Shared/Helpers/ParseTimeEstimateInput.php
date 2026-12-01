<?php

namespace App\Actions\Shared\Helpers;

class ParseTimeEstimateInput
{
    public const int HOURS_PER_WORK_DAY = 8;

    public const int HOURS_PER_WORK_WEEK = 40;

    private const int MINUTES_PER_HOUR = 60;

    private const int MINUTES_PER_WORK_DAY = self::HOURS_PER_WORK_DAY * self::MINUTES_PER_HOUR;

    private const int MINUTES_PER_WORK_WEEK = self::HOURS_PER_WORK_WEEK * self::MINUTES_PER_HOUR;

    private const string UNIT_PATTERN = '/(\d+(?:\.\d+)?)\s*(weeks?|w|days?|d|hours?|h)\b/i';

    /**
     * @return array{success: true, minutes: int|null}|array{success: false, error: string}
     */
    public function handle(string $value): array
    {
        $trimmed = trim(mb_strtolower($value));

        if ($trimmed === '') {
            return ['success' => true, 'minutes' => null];
        }

        if (preg_match_all(self::UNIT_PATTERN, $trimmed, $matches, PREG_OFFSET_CAPTURE) > 0) {
            $consumedLength = 0;

            foreach ($matches[0] as $match) {
                $consumedLength = max($consumedLength, $match[1] + strlen($match[0]));
            }

            $remainder = trim(substr($trimmed, $consumedLength));

            if ($remainder !== '') {
                return [
                    'success' => false,
                    'error' => 'Use formats like 4 days, 1 week, 6h, or a plain number of hours.',
                ];
            }

            $totalMinutes = 0;

            foreach ($matches[1] as $index => $amountMatch) {
                $totalMinutes += $this->unitTokenToMinutes(
                    (float) $amountMatch[0],
                    $matches[2][$index][0],
                );
            }

            $roundedMinutes = (int) round($totalMinutes);

            if ($roundedMinutes < 1) {
                return [
                    'success' => false,
                    'error' => 'Time estimate must be at least 1 hour.',
                ];
            }

            return ['success' => true, 'minutes' => $roundedMinutes];
        }

        if (preg_match('/^\d+(?:\.\d+)?$/', $trimmed) === 1) {
            $minutes = (int) round((float) $trimmed * self::MINUTES_PER_HOUR);

            if ($minutes < 1) {
                return [
                    'success' => false,
                    'error' => 'Time estimate must be at least 1 hour.',
                ];
            }

            return ['success' => true, 'minutes' => $minutes];
        }

        return [
            'success' => false,
            'error' => 'Use formats like 4 days, 1 week, 6h, or a plain number of hours.',
        ];
    }

    private function unitTokenToMinutes(float $amount, string $unit): float
    {
        $unit = mb_strtolower($unit);

        if (str_starts_with($unit, 'w')) {
            return $amount * self::MINUTES_PER_WORK_WEEK;
        }

        if (str_starts_with($unit, 'd')) {
            return $amount * self::MINUTES_PER_WORK_DAY;
        }

        return $amount * self::MINUTES_PER_HOUR;
    }
}
