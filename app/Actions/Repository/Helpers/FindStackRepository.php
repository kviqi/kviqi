<?php

namespace App\Actions\Repository\Helpers;

use App\Models\AiRepository;
use Illuminate\Database\Eloquent\Builder;

class FindStackRepository
{
    /**
     * A query for one stack's repositories, whoever is signed in.
     *
     * @return Builder<AiRepository>
     */
    public function forStack(int $stackId): Builder
    {
        return AiRepository::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', $stackId);
    }

    /**
     * Find a stack's repository by its `owner/repo` name. GitHub names are case-insensitive.
     */
    public function byName(int $stackId, string $name): ?AiRepository
    {
        return $this->forStack($stackId)
            ->whereRaw('lower(name) = ?', [mb_strtolower(trim($name))])
            ->first();
    }

    /**
     * Find a stack's repository by its public id.
     */
    public function byPublicId(int $stackId, string $publicId): ?AiRepository
    {
        return $this->forStack($stackId)
            ->where('public_id', $publicId)
            ->first();
    }
}
