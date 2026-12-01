<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Dashboard\GetDashboardStats;
use App\Models\Task;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_dashboard')]
#[Description('Your dashboard: your open, due and overdue tasks, and how the work is spread. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class GetDashboard extends PersonalTool
{
    public function handle(GetDashboardStats $getDashboardStats): ResponseFactory
    {
        $this->authorize('viewAny', Task::class);

        return Response::structured($getDashboardStats->handle($this->person())->toArray());
    }
}
