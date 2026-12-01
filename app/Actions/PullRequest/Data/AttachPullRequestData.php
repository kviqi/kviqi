<?php

namespace App\Actions\PullRequest\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class AttachPullRequestData extends Data
{
    public function __construct(
        public readonly string $url,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'url' => ['bail', 'required', 'string', 'max:500'],
        ];
    }
}
