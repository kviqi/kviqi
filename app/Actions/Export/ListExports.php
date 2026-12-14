<?php

namespace App\Actions\Export;

use App\Actions\Export\Data\ExportData;
use App\Actions\Export\Helpers\ExportLinks;
use App\Actions\Export\Helpers\FailStuckExports;
use App\Enums\ExportScope;
use App\Models\StackExport;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

class ListExports
{
    public function __construct(
        private readonly ExportLinks $exportLinks,
        private readonly FailStuckExports $failStuckExports,
    ) {}

    /**
     * The actor's stack exports (admins only) or their own personal exports, newest first.
     * Only the person who started an export gets its download link.
     *
     * @return list<ExportData>
     *
     * @throws AuthorizationException when a member asks for the stack's exports
     */
    public function handle(User $actor, ExportScope $scope): array
    {
        if ($scope === ExportScope::Stack) {
            Gate::forUser($actor)->authorize('export-stack');
        }

        $exports = StackExport::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', (int) $actor->stack_id)
            ->where('scope', $scope)
            ->when($scope === ExportScope::Person, fn ($query) => $query->where('user_id', $actor->id));

        // The page polls this, so a lost job shows as failed and the export can be started again.
        $this->failStuckExports->handle($exports);

        return array_values($exports
            ->with('user')
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (StackExport $export): ExportData => $this->exportLinks->data($export, $actor))
            ->all());
    }
}
