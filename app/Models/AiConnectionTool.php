<?php

namespace App\Models;

use App\Enums\RoutinePermission;
use Database\Factories\AiConnectionToolFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A tool an outside MCP server offers, as kviqi last read it, and what runs may do with it.
 *
 * @property int $id
 * @property int $connection_id
 * @property string $name the tool's name on its own server
 * @property string $gateway_name its name on kviqi's gateway: `<slug>__<tool>`, plain and short enough for every agent tool
 * @property string|null $title
 * @property string|null $description
 * @property array<string, mixed> $input_schema
 * @property bool $is_read_only the server says it changes nothing
 * @property RoutinePermission $mode
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class AiConnectionTool extends Model
{
    /** @use HasFactory<AiConnectionToolFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'input_schema' => 'array',
            'is_read_only' => 'boolean',
            'mode' => RoutinePermission::class,
        ];
    }

    /**
     * @return BelongsTo<AiConnection, $this>
     */
    public function connection(): BelongsTo
    {
        return $this->belongsTo(AiConnection::class, 'connection_id');
    }
}
