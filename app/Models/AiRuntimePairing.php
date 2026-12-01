<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A pending request from a daemon to be paired with a person's account.
 *
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property int|null $stack_id
 * @property string $device_code_hash
 * @property string $user_code
 * @property int|null $approved_by
 * @property bool $is_shared
 * @property int|null $runtime_id
 * @property Carbon $expires_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class AiRuntimePairing extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'is_shared' => 'boolean',
        ];
    }
}
