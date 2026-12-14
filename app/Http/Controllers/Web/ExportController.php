<?php

namespace App\Http\Controllers\Web;

use App\Actions\Export\DownloadExport;
use App\Actions\Export\ListExports;
use App\Actions\Export\StartPersonalExport;
use App\Actions\Export\StartStackExport;
use App\Enums\ExportScope;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exports: everything in the stack (Stack settings → Export, admins only) and a person's own
 * data (Settings → Profile). The zip downloads through a signed link for its starter only.
 */
class ExportController extends Controller
{
    public function __construct(
        private readonly ListExports $listExports,
        private readonly StartStackExport $startStackExport,
        private readonly StartPersonalExport $startPersonalExport,
        private readonly DownloadExport $downloadExport,
    ) {}

    /** Render the stack's exports. */
    public function index(Request $request): Response
    {
        Gate::authorize('export-stack');

        return Inertia::render('stack-settings/export', [
            'exports' => $this->listExports->handle($request->user(), ExportScope::Stack),
        ]);
    }

    /** Start exporting everything in the stack. */
    public function storeStack(Request $request): RedirectResponse
    {
        $this->startStackExport->handle($request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Export started. You get an email when it is ready.')]);

        return redirect()->back();
    }

    /** Start exporting the signed-in person's own data. */
    public function storePersonal(Request $request): RedirectResponse
    {
        $this->startPersonalExport->handle($request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Export started. You get an email when it is ready.')]);

        return redirect()->back();
    }

    /** Download an export's zip through its signed link. */
    public function download(Request $request, string $export): StreamedResponse
    {
        return $this->downloadExport->handle($request->user(), $export);
    }
}
