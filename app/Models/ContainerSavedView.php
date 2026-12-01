<?php

namespace App\Models;

use App\Enums\ContainerView;
use Database\Factories\ContainerSavedViewFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A named, shared filter on a container. Everyone who can see the container sees its views.
 *
 * @property int $id
 * @property string $public_id
 * @property int $container_id
 * @property string $name
 * @property ContainerView $layout
 * @property array<string, mixed> $filters
 * @property int $sort_order
 * @property int|null $created_by_user_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class ContainerSavedView extends Model
{
    /** @use HasFactory<ContainerSavedViewFactory> */
    use HasFactory;

    protected $table = 'container_views';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'layout' => ContainerView::class,
            'filters' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Container, $this>
     */
    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
