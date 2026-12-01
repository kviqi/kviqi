<?php

namespace App\Actions\AgentRuntime\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RuntimeSyncData extends Data
{
    /**
     * @param  array<string, mixed>  $capabilities
     * @param  array<int, RuntimeAttemptReportData>  $attempts
     */
    public function __construct(
        public readonly int $protocol,
        public readonly string $daemon_version,
        public readonly int $capacity,
        public readonly array $capabilities = [],
        #[DataCollectionOf(RuntimeAttemptReportData::class)]
        public readonly array $attempts = [],
        public readonly bool $fresh_start = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'protocol' => ['bail', 'required', 'integer'],
            'daemon_version' => ['bail', 'required', 'string', 'max:32'],
            'capacity' => ['bail', 'required', 'integer', 'min:0', 'max:20'],
            'capabilities' => ['sometimes', 'array'],
            'capabilities.tools' => ['sometimes', 'array', 'max:20'],
            'capabilities.tools.*.id' => ['required', 'string', 'max:32'],
            'capabilities.tools.*.version' => ['nullable', 'string', 'max:64'],
            'capabilities.tools.*.provider' => ['nullable', 'string', 'max:32', 'regex:/^[a-z0-9_-]+$/'],
            'fresh_start' => ['sometimes', 'boolean'],
            'attempts' => ['sometimes', 'array', 'max:20'],
        ];
    }
}
