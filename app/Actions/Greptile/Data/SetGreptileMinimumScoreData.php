<?php

namespace App\Actions\Greptile\Data;

use App\Actions\Greptile\Helpers\GreptileMinimumScore;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The lowest Greptile score, out of 5, that approves a pull request in the stack.
 */
#[TypeScript]
class SetGreptileMinimumScoreData extends Data
{
    public function __construct(
        public readonly int $minimum_score,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'minimum_score' => ['required', 'integer', 'between:1,'.GreptileMinimumScore::HIGHEST],
        ];
    }
}
