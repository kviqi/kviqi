<?php

namespace App\Models;

use Database\Factories\ContainerRepositoryFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Links a repository to a container. A container has at most one repository.
 *
 * @property int $id
 * @property int $container_id
 * @property int $repository_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class ContainerRepository extends Model
{
    /** @use HasFactory<ContainerRepositoryFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Container, $this>
     */
    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class);
    }
}
