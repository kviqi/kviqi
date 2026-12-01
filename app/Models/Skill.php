<?php

namespace App\Models;

use App\Actions\Skill\Helpers\SkillPlace;
use App\Enums\SkillLevel;
use App\Models\Concerns\BelongsToStack;
use Database\Factories\SkillFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * On-demand know-how for agents, in the Agent Skills format. It belongs to the whole workspace,
 * to one project (`container_id`) or to one agent (`agent_id`), and its name is unique there.
 *
 * @property int $id
 * @property string $public_id
 * @property int $stack_id
 * @property int|null $container_id
 * @property int|null $agent_id
 * @property int|null $created_by
 * @property string $name lowercase letters, digits and single hyphens
 * @property string $description when an agent should use it
 * @property string $instructions Markdown, the body of its `SKILL.md`
 * @property list<array{path: string, content: string}> $files reference files beside its `SKILL.md`
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class Skill extends Model
{
    /** @use HasFactory<SkillFactory> */
    use BelongsToStack, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'files' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function level(): SkillLevel
    {
        return match (true) {
            $this->agent_id !== null => SkillLevel::Agent,
            $this->container_id !== null => SkillLevel::Project,
            default => SkillLevel::Workspace,
        };
    }

    /** Expects `container` or `agent` loaded for a project's or an agent's skill. */
    public function place(): SkillPlace
    {
        return match ($this->level()) {
            SkillLevel::Agent => SkillPlace::agent($this->agent),
            SkillLevel::Project => SkillPlace::project($this->container),
            SkillLevel::Workspace => SkillPlace::workspace($this->stack_id),
        };
    }

    /**
     * @return BelongsTo<Container, $this>
     */
    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class);
    }

    /**
     * @return BelongsTo<AiAgent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'agent_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
