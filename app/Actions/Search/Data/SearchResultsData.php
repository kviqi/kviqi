<?php

namespace App\Actions\Search\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class SearchResultsData extends Data
{
    /**
     * @param  DataCollection<int, SearchHitData>  $tasks
     * @param  DataCollection<int, SearchHitData>  $containers
     * @param  DataCollection<int, SearchHitData>  $comments
     * @param  DataCollection<int, SearchHitData>  $notes  notes on projects' notice boards
     * @param  DataCollection<int, SearchHitData>  $todos
     */
    public function __construct(
        #[DataCollectionOf(SearchHitData::class)]
        public readonly DataCollection $tasks,
        #[DataCollectionOf(SearchHitData::class)]
        public readonly DataCollection $containers,
        #[DataCollectionOf(SearchHitData::class)]
        public readonly DataCollection $comments,
        #[DataCollectionOf(SearchHitData::class)]
        public readonly DataCollection $notes,
        #[DataCollectionOf(SearchHitData::class)]
        public readonly DataCollection $todos,
    ) {}

    public static function emptyResults(): self
    {
        return new self(
            tasks: SearchHitData::collect([], DataCollection::class),
            containers: SearchHitData::collect([], DataCollection::class),
            comments: SearchHitData::collect([], DataCollection::class),
            notes: SearchHitData::collect([], DataCollection::class),
            todos: SearchHitData::collect([], DataCollection::class),
        );
    }
}
