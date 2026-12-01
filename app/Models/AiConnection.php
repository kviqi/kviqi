<?php

namespace App\Models;

use App\Casts\LenientEncrypted;
use App\Enums\ConnectionAuth;
use App\Models\Concerns\BelongsToStack;
use Database\Factories\AiConnectionFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An outside MCP server a stack's admins connect, so the agents and runtimes it is granted to can
 * use its tools through kviqi's tool gateway. Its token stays on the server.
 *
 * @property int $id
 * @property string $public_id
 * @property int $stack_id
 * @property int|null $created_by
 * @property string $name
 * @property string $slug unique in the stack; the start of its tools' names on the gateway
 * @property string $url the server's HTTPS address
 * @property ConnectionAuth $auth how kviqi signs in to it: a bearer token, or OAuth
 * @property string|null $token the bearer token kviqi sends it, encrypted
 * @property array{access_token: string, refresh_token: string|null, expires_at: int|null, client_id: string|null, client_secret: string|null}|null $oauth
 *                                                                                                                                                         the OAuth tokens kviqi signed in with, encrypted; null until a stack admin signs in
 * @property Carbon|null $tools_refreshed_at
 * @property string|null $refresh_error why its tools could not be read last time
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Hidden(['token', 'oauth'])]
#[Unguarded]
class AiConnection extends Model
{
    /** @use HasFactory<AiConnectionFactory> */
    use BelongsToStack, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'auth' => 'token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'token' => LenientEncrypted::class,
            'auth' => ConnectionAuth::class,
            'oauth' => 'encrypted:array',
            'tools_refreshed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return HasMany<AiConnectionTool, $this>
     */
    public function tools(): HasMany
    {
        return $this->hasMany(AiConnectionTool::class, 'connection_id');
    }

    /**
     * @return HasMany<AiConnectionGrant, $this>
     */
    public function grants(): HasMany
    {
        return $this->hasMany(AiConnectionGrant::class, 'connection_id');
    }
}
