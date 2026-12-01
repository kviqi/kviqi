<?php

namespace App\Actions\AgentApproval\Helpers;

/**
 * One canonical form of an approval's action, so its hash does not depend on key order
 * or on how the database stores JSON. Objects have their keys sorted at every level,
 * lists keep their order, and the result is encoded the way the model's `array` cast
 * encodes it. The proposal stores this form, and approving recomputes the hash from
 * what is stored.
 */
class CanonicalAgentAction
{
    /**
     * @param  array<string, mixed>  $action
     * @return array<string, mixed>
     */
    public function normalize(array $action): array
    {
        return $this->sortKeys($action);
    }

    /**
     * @param  array<string, mixed>  $action
     */
    public function hash(array $action): string
    {
        return hash('sha256', json_encode($this->normalize($action), JSON_THROW_ON_ERROR));
    }

    /**
     * @param  array<array-key, mixed>  $value
     * @return array<array-key, mixed>
     */
    private function sortKeys(array $value): array
    {
        if (! array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        return array_map(fn (mixed $item): mixed => is_array($item) ? $this->sortKeys($item) : $item, $value);
    }
}
