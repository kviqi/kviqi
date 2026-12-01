<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Existing conversations are all direct, which the default gives them.
     */
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->string('kind', 16)->default('direct')->after('stack_id');
            $table->string('title', 120)->nullable()->after('pair_key');
            $table->foreignId('created_by')->nullable()->after('title')->constrained('users')->nullOnDelete();

            $table->index('created_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex(['created_by']);
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['kind', 'title']);
        });
    }
};
