<?php

namespace App\Actions\AgentRuntime\Data;

use App\Actions\AgentRuntime\SyncRuntime;
use App\Enums\AgentRunStatus;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RuntimeAttemptReportData extends Data
{
    /**
     * @param  array<int, RuntimeEventData>  $events
     * @param  array<string, mixed>|null  $usage
     */
    public function __construct(
        public readonly string $attempt,
        #[DataCollectionOf(RuntimeEventData::class)]
        public readonly array $events = [],
        public readonly ?AgentRunStatus $state = null,
        public readonly ?string $summary = null,
        public readonly ?string $error_code = null,
        public readonly ?array $usage = null,
        public readonly ?string $pull_request_url = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'attempt' => ['bail', 'required', 'string', 'max:10'],
            'events' => ['sometimes', 'array', 'max:'.SyncRuntime::MAX_EVENTS_PER_REPORT],
            'state' => ['nullable', Rule::enum(AgentRunStatus::class)->only([
                AgentRunStatus::Succeeded,
                AgentRunStatus::Failed,
            ])],
            'summary' => ['nullable', 'string', 'max:10000'],
            'error_code' => ['nullable', 'string', 'max:64'],
            'usage' => ['nullable', 'array'],
            'pull_request_url' => ['nullable', 'string', 'max:500'],
        ];
    }
}
