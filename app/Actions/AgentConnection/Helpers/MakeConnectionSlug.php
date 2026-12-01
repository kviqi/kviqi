<?php

namespace App\Actions\AgentConnection\Helpers;

use App\Models\AiConnection;
use Illuminate\Support\Str;

class MakeConnectionSlug
{
    public const int MAX_LENGTH = 20;

    /**
     * A short, plain name for the connection, unique in its stack, that starts its tools' names
     * on the gateway: `shipping` for "Shipping service", then `shipping_2` and so on.
     */
    public function handle(int $stackId, string $name): string
    {
        $base = Str::limit(Str::slug($name, '_'), self::MAX_LENGTH - 3, '');
        $base = rtrim($base === '' ? 'mcp' : $base, '_');
        $taken = AiConnection::query()->withoutGlobalScope('stack')->where('stack_id', $stackId)->pluck('slug')->all();
        $slug = $base;

        for ($number = 2; in_array($slug, $taken, true); $number++) {
            $slug = "{$base}_{$number}";
        }

        return $slug;
    }
}
