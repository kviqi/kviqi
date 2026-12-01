<?php

namespace App\Actions\Shared\Helpers;

use Illuminate\Database\Eloquent\Model;

class GeneratePublicId
{
    private const string UPPER = 'ABCDEFGHJKLMNPQRSTUVWXYZ';

    private const string LOWER = 'abcdefghjkmnpqrstuvwxyz';

    private const string DIGITS = '23456789';

    private const int MAX_UPPERCASE = 2;

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function unique(
        int $length,
        string $modelClass,
        bool $withTrashed = false,
        ?string $withoutGlobalScope = null,
    ): string {
        do {
            $publicId = $this->candidate($length);
            $query = $modelClass::query();

            if ($withoutGlobalScope !== null) {
                $query = $query->withoutGlobalScope($withoutGlobalScope);
            }

            if ($withTrashed && method_exists($modelClass, 'withTrashed')) {
                $query = $query->withTrashed();
            }
        } while ($query->where('public_id', $publicId)->exists());

        return $publicId;
    }

    public function candidate(int $length): string
    {
        $positions = range(0, $length - 1);
        shuffle($positions);

        $uppercaseCount = random_int(0, self::MAX_UPPERCASE);
        $uppercasePositions = array_flip(array_slice($positions, 0, $uppercaseCount));

        $lowercaseAndDigits = self::LOWER.self::DIGITS;
        $lowercaseAndDigitsMaxIndex = strlen($lowercaseAndDigits) - 1;
        $upperMaxIndex = strlen(self::UPPER) - 1;

        $candidate = '';

        for ($index = 0; $index < $length; $index++) {
            if (isset($uppercasePositions[$index])) {
                $candidate .= self::UPPER[random_int(0, $upperMaxIndex)];

                continue;
            }

            $candidate .= $lowercaseAndDigits[random_int(0, $lowercaseAndDigitsMaxIndex)];
        }

        return $candidate;
    }
}
