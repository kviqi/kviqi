<?php

namespace App\Http\Controllers\Web;

use App\Actions\Activity\ArchiveActivity;
use App\Actions\Activity\ArchiveActivityGroup;
use App\Actions\Activity\ArchiveAllActivity;
use App\Actions\Activity\Data\ArchiveAllActivityData;
use App\Actions\Activity\Data\RemindActivityGroupData;
use App\Actions\Activity\MarkActivityGroupRead;
use App\Actions\Activity\MarkActivityGroupUnread;
use App\Actions\Activity\MarkActivityRead;
use App\Actions\Activity\MarkAllActivityRead;
use App\Actions\Activity\OpenActivity;
use App\Actions\Activity\RemindActivityGroup;
use App\Actions\Activity\RestoreActivity;
use App\Actions\Activity\RestoreActivityGroup;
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
        private readonly MarkActivityGroupRead $markActivityGroupRead,
        private readonly MarkActivityGroupUnread $markActivityGroupUnread,
        private readonly ArchiveActivityGroup $archiveActivityGroup,
        private readonly RestoreActivityGroup $restoreActivityGroup,
        private readonly RemindActivityGroup $remindActivityGroup,
    ) {}

    /** The lines now live on the For you page, beside the person's todos. */
    public function index(): RedirectResponse
    {
        return redirect()->route('for-you.index');
    }

    /** The lines the person cleared, on the For you page. */
    public function archived(): RedirectResponse
    {
        return redirect()->route('for-you.index', ['view' => ForYouView::Done]);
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

    /** Mark a For you row read, every line about its task, as opening it does. */
    public function markGroupRead(string $notification, Request $request): RedirectResponse
    {
        $this->markActivityGroupRead->handle($request->user(), $notification);

        return redirect()->back();
    }

    /** Mark a For you row new again. */
    public function markGroupUnread(string $notification, Request $request): RedirectResponse
    {
        $this->markActivityGroupUnread->handle($request->user(), $notification);

        return redirect()->back();
    }

    /** Mark a For you row done: it leaves the inbox for Done. */
    public function archiveGroup(string $notification, Request $request): RedirectResponse
    {
        $this->archiveActivityGroup->handle($request->user(), $notification);

        return redirect()->back();
    }

    /** Put a For you row the person marked done back in their inbox. */
    public function restoreGroup(string $notification, Request $request): RedirectResponse
    {
        $this->restoreActivityGroup->handle($request->user(), $notification);

        return redirect()->back();
    }

    /** Put a For you row off until a time, or bring it back now. */
    public function remindGroup(string $notification, RemindActivityGroupData $data, Request $request): RedirectResponse
    {
        $this->remindActivityGroup->handle($request->user(), $notification, $data);

        return redirect()->back();
    }
}
