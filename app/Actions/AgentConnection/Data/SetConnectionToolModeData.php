<?php

namespace App\Actions\AgentConnection\Data;

use App\Enums\RoutinePermission;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** What runs may do with one of a connection's tools. Ask first comes with approvals for outside tools. */
#[TypeScript]
class SetConnectionToolModeData extends Data
{
    public function __construct(
        public readonly string $tool,
        public readonly RoutinePermission $mode,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'tool' => ['required', 'string', 'max:255'],
            'mode' => ['required', Rule::enum(RoutinePermission::class)],
        ];
    }
}
