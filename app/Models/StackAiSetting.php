<?php

namespace App\Models;

use App\Enums\AiProvider;
use Database\Factories\StackAiSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Per-stack BYOK AI configuration.
 *
 * @property int $id
 * @property int $stack_id
 * @property bool $enabled
 * @property AiProvider $provider
 * @property string $model
 * @property string|null $api_key
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class StackAiSetting extends Model
{
    /** @use HasFactory<StackAiSettingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'provider' => AiProvider::class,
            'api_key' => 'encrypted',
        ];
    }

    /**
     * Whether a usable API key is stored.
     */
    public function hasApiKey(): bool
    {
        return filled($this->api_key);
    }

    /**
     * Whether standup generation can run for this stack.
     */
    public function isReady(): bool
    {
        return $this->enabled && $this->hasApiKey();
    }

    /**
     * @return BelongsTo<Stack, $this>
     */
    public function stack(): BelongsTo
    {
        return $this->belongsTo(Stack::class);
    }
}
