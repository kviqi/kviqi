<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStack;
use Database\Factories\AiRepositoryFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A GitHub repository that agents in linked containers may work on.
 *
 * The setup and test commands live here, never in a file in the repository, because an
 * agent or a pull request could change that file.
 *
 * @property int $id
 * @property string $public_id
 * @property int $stack_id
 * @property string $name
 * @property string|null $remote_url
 * @property string $default_branch
 * @property list<string> $setup_commands
 * @property list<string> $test_commands
 * @property int|null $created_by
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class AiRepository extends Model
{
    /** @use HasFactory<AiRepositoryFactory> */
    use BelongsToStack, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'setup_commands' => 'array',
            'test_commands' => 'array',
        ];
    }

    /**
     * Use the opaque public id in route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * The remote to clone: the one set on the repository, or GitHub's HTTPS remote for its name.
     */
    public function cloneUrl(): string
    {
        return filled($this->remote_url) ? $this->remote_url : $this->gitHubHttpsUrl();
    }

    /**
     * The remote over HTTPS. The runtime clones with the owner's `gh` login, so an SSH remote,
     * which can only point at github.com, becomes the same repository's HTTPS address.
     */
    public function httpsCloneUrl(): string
    {
        $cloneUrl = $this->cloneUrl();

        return str_starts_with($cloneUrl, 'https://') ? $cloneUrl : $this->gitHubHttpsUrl();
    }

    private function gitHubHttpsUrl(): string
    {
        return "https://github.com/{$this->name}.git";
    }

    /**
     * The containers this repository is linked to.
     *
     * @return HasMany<ContainerRepository, $this>
     */
    public function containerLinks(): HasMany
    {
        return $this->hasMany(ContainerRepository::class, 'repository_id');
    }
}
