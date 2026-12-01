<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStack;
use Database\Factories\PersonalityPresetFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Ready-made instructions for how an agent talks and behaves, which a workspace's admins keep for
 * everyone there to start from when making or changing an agent.
 *
 * @property int $id
 * @property string $public_id
 * @property int $stack_id
 * @property int|null $created_by
 * @property string $name unique in the workspace
 * @property string $instructions
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class PersonalityPreset extends Model
{
    /** @use HasFactory<PersonalityPresetFactory> */
    use BelongsToStack, HasFactory;

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
