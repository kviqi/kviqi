<?php

namespace App\Http\Controllers\Web;

use App\Actions\Container\CreateContainerSavedView;
use App\Actions\Container\Data\SaveContainerViewData;
use App\Actions\Container\DeleteContainerSavedView;
use App\Actions\Container\UpdateContainerSavedView;
use App\Http\Controllers\Controller;
use App\Models\Container;
use App\Models\ContainerSavedView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ContainerSavedViewController extends Controller
{
    public function __construct(
        private readonly CreateContainerSavedView $createContainerSavedView,
        private readonly UpdateContainerSavedView $updateContainerSavedView,
        private readonly DeleteContainerSavedView $deleteContainerSavedView,
    ) {}

    public function store(SaveContainerViewData $data, Request $request, Container $container): RedirectResponse
    {
        Gate::authorize('update', $container);

        $this->createContainerSavedView->handle($request->user(), $container, $data);

        return redirect()->back();
    }

    public function update(SaveContainerViewData $data, Container $container, string $view): RedirectResponse
    {
        Gate::authorize('update', $container);

        $this->updateContainerSavedView->handle($container, $this->findView($container, $view), $data);

        return redirect()->back();
    }

    public function destroy(Container $container, string $view): RedirectResponse
    {
        Gate::authorize('update', $container);

        $this->deleteContainerSavedView->handle($container, $this->findView($container, $view));

        return redirect()->back();
    }

    private function findView(Container $container, string $publicId): ContainerSavedView
    {
        $savedView = $container->savedViews()->where('public_id', $publicId)->first();

        abort_if(! $savedView instanceof ContainerSavedView, 404);

        return $savedView;
    }
}
