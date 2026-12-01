<?php

namespace App\Http\Controllers\Web;

use App\Actions\Activity\ArchiveActivity;
use App\Actions\Activity\ArchiveAllActivity;
use App\Actions\Activity\Data\ArchiveAllActivityData;
use App\Actions\Activity\MarkActivityRead;
use App\Actions\Activity\MarkAllActivityRead;
use App\Actions\Activity\OpenActivity;
use App\Actions\Activity\RestoreActivity;
use App\Enums\ForYouView;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function __construct(
        private readonly OpenActivity $openActivity,
        private readonly MarkActivityRead $markActivityRead,
        private readonly MarkAllActivityRead $markAllActivityRead,
        private readonly ArchiveActivity $archiveActivity,
        private readonly RestoreActivity $restoreActivity,
        private readonly ArchiveAllActivity $archiveAllActivity,
    ) {}

    /** The lines now live on the For you page, beside the person's todos. */
    public function index(): RedirectResponse
    {
        return redirect()->route('for-you.index');
    }

    /** The lines the person cleared, on the For you page. */
    public function archived(): RedirectResponse
    {
        return redirect()->route('for-you.index', ['view' => ForYouView::Cleared]);
    }

    /** Mark a line read and go to what it is about. */
    public function open(string $notification, Request $request): RedirectResponse
    {
        return redirect($this->openActivity->handle($request->user(), $notification));
    }

    /** Mark a line read and stay on the page, as opening it on the For you page does. */
    public function markRead(string $notification, Request $request): RedirectResponse
    {
        $this->markActivityRead->handle($request->user(), $notification);

        return redirect()->back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $this->markAllActivityRead->handle($request->user());

        return redirect()->back();
    }

    /** Clear one line from the list into the archive. */
    public function archive(string $notification, Request $request): RedirectResponse
    {
        $this->archiveActivity->handle($request->user(), $notification);

        return redirect()->back();
    }

    /** Put a cleared line back in the list. */
    public function restore(string $notification, Request $request): RedirectResponse
    {
        $this->restoreActivity->handle($request->user(), $notification);

        return redirect()->back();
    }

    /** Clear every line in the list, or only people's or agents' lines, into the archive. */
    public function archiveAll(ArchiveAllActivityData $data, Request $request): RedirectResponse
    {
        $this->archiveAllActivity->handle($request->user(), $data);

        return redirect()->back();
    }
}
