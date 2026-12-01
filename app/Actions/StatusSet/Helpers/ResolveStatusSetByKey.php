<?php

namespace App\Actions\StatusSet\Helpers;

use App\Models\StatusSet;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class ResolveStatusSetByKey
{
    /**
     * @throws ValidationException
     */
    public function handle(User $user, string $key, string $field = 'status_set_key'): StatusSet
    {
        $query = StatusSet::query()->where('key', $key);

        if (! $user->is_admin) {
            $query->where('stack_id', $user->stack_id);
        }

        return $this->firstOrFail($query, $field);
    }

    /**
     * @throws ValidationException
     */
    public function forStack(int $stackId, string $key, string $field = 'status_set_key'): StatusSet
    {
        $query = StatusSet::query()
            ->where('stack_id', $stackId)
            ->where('key', $key);

        return $this->firstOrFail($query, $field);
    }

    /**
     * @param  Builder<StatusSet>  $query
     *
     * @throws ValidationException
     */
    private function firstOrFail($query, string $field): StatusSet
    {
        $statusSet = $query->first();

        if (! $statusSet instanceof StatusSet) {
            throw ValidationException::withMessages([
                $field => ['The selected status set is invalid.'],
            ]);
        }

        return $statusSet;
    }
}
