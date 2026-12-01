<?php

namespace App\Actions\ContainerBrief\Data;

use App\Enums\ContainerBriefStatus;
use App\Models\ContainerBrief;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ContainerBriefData extends Data
{
    /**
     * @param  DataCollection<int, ContainerBriefItemData>  $finished
     * @param  DataCollection<int, ContainerBriefItemData>  $unfinished
     * @param  DataCollection<int, ContainerBriefItemData>  $in_progress
     * @param  DataCollection<int, ContainerBriefItemData>  $needs_action
     */
    public function __construct(
        public readonly string $public_id,
        public readonly ContainerBriefStatus $status,
        public readonly ?string $ran_at,
        public readonly string $created_at,
        public readonly string $requested_by_name,
        public readonly ?string $focus,
        #[DataCollectionOf(ContainerBriefItemData::class)]
        public readonly DataCollection $finished,
        #[DataCollectionOf(ContainerBriefItemData::class)]
        public readonly DataCollection $unfinished,
        #[DataCollectionOf(ContainerBriefItemData::class)]
        public readonly DataCollection $in_progress,
        #[DataCollectionOf(ContainerBriefItemData::class)]
        public readonly DataCollection $needs_action,
        public readonly ?string $error_message,
    ) {}

    /**
     * @return array{focus: string, finished: list<never>, unfinished: list<never>, in_progress: list<never>, needs_action: list<never>}
     */
    public static function emptySummary(): array
    {
        return [
            'focus' => 'This container has no tasks yet.',
            'finished' => [],
            'unfinished' => [],
            'in_progress' => [],
            'needs_action' => [],
        ];
    }

    public static function fromModel(ContainerBrief $brief): self
    {
        $brief->loadMissing('user');
        $summary = $brief->summary ?? [];

        return new self(
            public_id: $brief->public_id,
            status: $brief->status,
            ran_at: $brief->ran_at?->toIso8601String(),
            created_at: $brief->created_at->toIso8601String(),
            requested_by_name: $brief->user?->name ?? 'Someone',
            focus: isset($summary['focus']) ? (string) $summary['focus'] : null,
            finished: self::items($summary['finished'] ?? []),
            unfinished: self::items($summary['unfinished'] ?? []),
            in_progress: self::items($summary['in_progress'] ?? []),
            needs_action: self::items($summary['needs_action'] ?? []),
            error_message: $brief->error_message,
        );
    }

    /**
     * @return DataCollection<int, ContainerBriefItemData>
     */
    private static function items(mixed $items): DataCollection
    {
        $rows = collect(is_array($items) ? $items : [])
            ->map(function (mixed $item): ?ContainerBriefItemData {
                if (! is_array($item)) {
                    return null;
                }

                $title = trim((string) ($item['title'] ?? ''));
                $detail = trim((string) ($item['detail'] ?? ''));

                if ($title === '' && $detail === '') {
                    return null;
                }

                return new ContainerBriefItemData(
                    title: $title !== '' ? $title : 'Update',
                    detail: $detail,
                );
            })
            ->filter()
            ->values();

        return ContainerBriefItemData::collect($rows, DataCollection::class);
    }
}
