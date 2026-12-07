<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Chats whose container was deleted before `DeleteContainer` started making them plain chats again
 * still point at it. Nobody can open the deleted container, and the Chat sidebar leaves out chats
 * that belong to one, so they would be lost. They become plain chats, as `DeleteContainer` now
 * makes them.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('conversations')
            ->where('kind', 'chat')
            ->whereIn('container_id', DB::table('containers')->whereNotNull('deleted_at')->select('id'))
            ->update(['container_id' => null]);
    }

    /**
     * Reverse the migrations. Which container each chat belonged to isn't kept, so nothing changes.
     */
    public function down(): void {}
};
