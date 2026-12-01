<?php

use App\Notifications\ActivityNotification;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Named here because the generated name is longer than the 63 characters Postgres keeps. */
    private const string LIST_INDEX = 'notifications_list_index';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->boolean('from_agent')->default(false)->after('data');
            $table->timestamp('archived_at')->nullable()->after('read_at');

            $table->index(['notifiable_type', 'notifiable_id', 'archived_at', 'from_agent'], self::LIST_INDEX);
        });

        // Lines written before the column was there: an agent's own lines are the ones about its runs.
        DB::table('notifications')
            ->where('type', ActivityNotification::class)
            ->where(fn (Builder $query) => $query
                ->where('data', 'like', '%"kind":"agent_finished"%')
                ->orWhere('data', 'like', '%"kind":"agent_failed"%'))
            ->update(['from_agent' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex(self::LIST_INDEX);
            $table->dropColumn(['from_agent', 'archived_at']);
        });
    }
};
