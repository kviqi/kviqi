<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ai_routine_emails', function (Blueprint $table) {
            $table->boolean('used_shared_sender')->default(true)->after('status');
            $table->index(['stack_id', 'used_shared_sender', 'sent_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_routine_emails', function (Blueprint $table) {
            $table->dropIndex(['stack_id', 'used_shared_sender', 'sent_at']);
            $table->dropColumn('used_shared_sender');
        });
    }
};
