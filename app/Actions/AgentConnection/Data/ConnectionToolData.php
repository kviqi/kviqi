<?php

namespace App\Actions\AgentConnection\Data;

use App\Enums\RoutinePermission;
use App\Models\AiConnectionTool;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A tool an outside server offers, and what runs may do with it. */
#[TypeScript]
class ConnectionToolData extends Data
{
    /**
     * @param  string  $gateway_name  what agents call it on kviqi's gateway
     */
    public function __construct(
        public readonly string $name,
        public readonly string $gateway_name,
        public readonly ?string $title,
        public readonly ?string $description,
        public readonly bool $is_read_only,
        public readonly RoutinePermission $mode,
    ) {}

    public static function fromModel(AiConnectionTool $tool): self
    {
        return new self($tool->name, $tool->gateway_name, $tool->title, $tool->description, $tool->is_read_only, $tool->mode);
    }
}
