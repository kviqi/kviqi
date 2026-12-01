<?php

namespace App\Models;

use App\Actions\Shared\Helpers\DeviceCodes;
use Database\Factories\DeviceSignInFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A pending request from the desktop app to sign in as a person.
 *
 * @property int $id
 * @property string $device_name
 * @property string $device_code_hash
 * @property string $user_code
 * @property int|null $approved_by
 * @property Carbon $expires_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Hidden(['device_code_hash'])]
#[Unguarded]
class DeviceSignIn extends Model
{
    /** @use HasFactory<DeviceSignInFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    /**
     * The sign-in waiting for approval under a user code, however the person typed it.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePendingFor(Builder $query, string $userCode): Builder
    {
        return $query
            ->where('user_code', DeviceCodes::normalizeUserCode($userCode))
            ->where('expires_at', '>', now())
            ->whereNull('approved_by');
    }
}
