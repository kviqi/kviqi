<?php

namespace App\Actions\Repository\Data;

use App\Models\AiRepository;
use App\Models\Container;
use App\Models\ContainerRepository;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * `remote_url` is the remote agents clone; `custom_remote_url` is the one set on the repository,
 * or null when it follows the name.
 */
#[TypeScript]
class RepositoryData extends Data
{
    /**
     * @param  list<string>  $setup_commands
     * @param  list<string>  $test_commands
     * @param  array<int, RepositoryContainerData>  $containers
     */
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly string $remote_url,
        public readonly ?string $custom_remote_url,
        public readonly string $default_branch,
        public readonly array $setup_commands,
        public readonly array $test_commands,
        public readonly array $containers,
        public readonly string $created_at,
    ) {}

    /**
     * Expects `containerLinks.container` to be loaded; it is loaded when missing.
     */
    public static function fromModel(AiRepository $repository): self
    {
        $repository->loadMissing('containerLinks.container');

        return new self(
            public_id: $repository->public_id,
            name: $repository->name,
            remote_url: $repository->cloneUrl(),
            custom_remote_url: $repository->remote_url,
            default_branch: $repository->default_branch,
            setup_commands: $repository->setup_commands,
            test_commands: $repository->test_commands,
            containers: $repository->containerLinks
                ->map(fn (ContainerRepository $link): ?Container => $link->container)
                ->filter()
                ->sortBy('name')
                ->map(fn (Container $container): RepositoryContainerData => RepositoryContainerData::fromModel($container))
                ->values()
                ->all(),
            created_at: $repository->created_at->toIso8601String(),
        );
    }
}
