<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. A bookmark of a project can open one of its tabs, and a person can keep
     * one bookmark per tab. The tab is an empty string, not null, for the target's own page, so
     * the unique index still keeps that bookmark single.
     */
    public function up(): void
    {
        Schema::table('bookmarks', function (Blueprint $table) {
            $table->string('tab', 16)->default('')->after('bookmarkable_id')->comment('a BookmarkTab, or empty for the target\'s own page');
        });

        Schema::table('bookmarks', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'bookmarkable_type', 'bookmarkable_id']);
            $table->unique(['user_id', 'bookmarkable_type', 'bookmarkable_id', 'tab']);
        });
    }

    /**
     * Reverse the migrations. Bookmarks of a tab, and of a sprint series, are removed.
     */
    public function down(): void
    {
        DB::table('bookmarks')
            ->where('tab', '!=', '')
            ->orWhere('bookmarkable_type', 'sprint_series')
            ->delete();

        Schema::table('bookmarks', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'bookmarkable_type', 'bookmarkable_id', 'tab']);
            $table->unique(['user_id', 'bookmarkable_type', 'bookmarkable_id']);
        });

        Schema::table('bookmarks', function (Blueprint $table) {
            $table->dropColumn('tab');
        });
    }
};
