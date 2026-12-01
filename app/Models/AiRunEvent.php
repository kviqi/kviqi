<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Something that happened during a run, as reported by its runtime.
 *
 * @property int $id
 * @property int $stack_id
 * @property int $run_id
 * @property int $attempt_id
 * @property int $seq
 * @property string $type
 * @property array<string, mixed> $payload
 * @property Carbon|null $created_at
 */
#[Unguarded]
class AiRunEvent extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }
}
