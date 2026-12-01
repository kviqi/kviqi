<?php

namespace App\Http\Controllers\Web;

use App\Actions\Stack\AcceptStackInvite;
use App\Actions\Stack\CreateStack;
use App\Actions\Stack\Data\CreateStackData;
use App\Actions\Stack\Helpers\SignUpPolicy;
use App\Actions\Stack\ListPendingStackInvites;
use App\Http\Controllers\Controller;
use App\Models\StackInvite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    public function __construct(
        private readonly ListPendingStackInvites $listPendingStackInvites,
        private readonly CreateStack $createStack,
        private readonly AcceptStackInvite $acceptStackInvite,
        private readonly SignUpPolicy $signUpPolicy,
    ) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasStack()) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('onboarding/index', [
            'invites' => $this->listPendingStackInvites->handle($user),
            'can_create_stack' => $this->signUpPolicy->canCreateStack($user),
        ]);
    }

    public function storeStack(CreateStackData $data, Request $request): RedirectResponse
    {
        $this->createStack->handle($request->user(), $data);

        return redirect()->route('dashboard');
    }

    public function acceptInvite(StackInvite $stackInvite, Request $request): RedirectResponse
    {
        $this->acceptStackInvite->handle($request->user(), $stackInvite);

        return redirect()->route('dashboard');
    }
}
