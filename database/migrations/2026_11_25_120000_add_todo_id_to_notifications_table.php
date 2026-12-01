<?php

use App\Notifications\ActivityNotification;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** How far apart, in seconds, an agent's result line and the todo it gave the same person can be written. */
    private const int BACKFILL_WINDOW_SECONDS = 10;

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->foreignId('task_id')->nullable()->after('from_agent')->index()->constrained()->nullOnDelete();
            $table->foreignId('todo_id')->nullable()->after('task_id')->index()->constrained()->nullOnDelete();
        });

        $this->linkEarlierLines();

        // Done todos now clear their line, as `ClearTodoActivity` does from here on.
        DB::table('notifications')
            ->whereNull('archived_at')
            ->whereIn('todo_id', DB::table('todos')->whereNotNull('completed_at')->select('id'))
            ->update(['archived_at' => now(), 'read_at' => DB::raw('COALESCE(read_at, CURRENT_TIMESTAMP)')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropForeign(['task_id']);
            $table->dropForeign(['todo_id']);
            $table->dropIndex(['task_id']);
            $table->dropIndex(['todo_id']);
            $table->dropColumn(['task_id', 'todo_id']);
        });
    }

    /**
     * Lines written before the columns were there: each is about the task its link opens, and an
     * agent's finished or failed line came with a todo for the same comment, written in the same
     * moment. Link them so the For you page can filter by project and show a line and its todo once.
     */
    private function linkEarlierLines(): void
    {
        DB::table('notifications')
            ->where('type', ActivityNotification::class)
            ->select(['id', 'notifiable_id', 'data', 'created_at'])
            ->lazyById(500, 'id')
            ->each(function (object $line): void {
                $data = json_decode($line->data, true);
                $taskPublicId = basename(parse_url($data['url'] ?? '', PHP_URL_PATH) ?: '');
                $taskId = DB::table('tasks')->where('public_id', $taskPublicId)->value('id');

                if ($taskId === null) {
                    return;
                }

                $isAgentResult = in_array($data['kind'] ?? null, ['agent_finished', 'agent_failed'], true);
                $createdAt = strtotime($line->created_at);
                $todoId = $isAgentResult
                    ? DB::table('todos')
                        ->where('user_id', $line->notifiable_id)
                        ->where('task_id', $taskId)
                        ->whereNotNull('task_comment_id')
                        ->whereBetween('created_at', [
                            date('Y-m-d H:i:s', $createdAt - self::BACKFILL_WINDOW_SECONDS),
                            date('Y-m-d H:i:s', $createdAt + self::BACKFILL_WINDOW_SECONDS),
                        ])
                        ->value('id')
                    : null;

                DB::table('notifications')->where('id', $line->id)->update(['task_id' => $taskId, 'todo_id' => $todoId]);
            });
    }
};
