<?php

namespace App\Actions\Standup\Data;

use App\Enums\StandupNoteStatus;
use App\Models\StandupNote;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class StandupNoteData extends Data
{
    /**
     * @param  DataCollection<int, StandupPointerData>  $pointers
     */
    public function __construct(
        public readonly string $public_id,
        public readonly StandupNoteStatus $status,
        public readonly string $period_start,
        public readonly ?string $ran_at,
        #[DataCollectionOf(StandupPointerData::class)]
        public readonly DataCollection $pointers,
        public readonly ?string $error_message,
    ) {}

    public static function fromModel(StandupNote $note): self
    {
        $pointers = collect($note->pointers ?? [])
            ->map(fn (array $pointer): StandupPointerData => new StandupPointerData(
                title: (string) ($pointer['title'] ?? ''),
                detail: (string) ($pointer['detail'] ?? ''),
            ))
            ->filter(fn (StandupPointerData $pointer): bool => $pointer->title !== '' || $pointer->detail !== '')
            ->values();

        return new self(
            public_id: $note->public_id,
            status: $note->status,
            period_start: $note->period_start->toIso8601String(),
            ran_at: $note->ran_at?->toIso8601String(),
            pointers: StandupPointerData::collect($pointers, DataCollection::class),
            error_message: $note->error_message,
        );
    }
}
