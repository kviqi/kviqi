<?php

namespace App\Models;

use App\Casts\LenientEncrypted;
use Database\Factories\StackGreptileSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The stack's Greptile API key, used to read Greptile's reviews of pull requests.
 *
 * @property int $id
 * @property int $stack_id
 * @property string|null $api_key the decrypted key, or null when none is stored or it can no longer be decrypted
 * @property Carbon|null $api_key_verified_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Table('stack_greptile_settings')]
#[Hidden(['api_key'])]
#[Unguarded]
class StackGreptileSetting extends Model
{
    /** @use HasFactory<StackGreptileSettingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'api_key' => LenientEncrypted::class,
            'api_key_verified_at' => 'datetime',
        ];
    }
}
