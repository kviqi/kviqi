<?php

namespace App\Actions\Container\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A channel the person is in, to show on a project's Chat tab.
 */
#[TypeScript]
class LinkProjectChannelData extends Data
{
    public function __construct(
        public readonly string $channel_public_id,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'channel_public_id' => ['required', 'string', 'max:32'],
        ];
    }
}
