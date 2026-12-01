<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. A bookmark points at a container or a conversation through a morph,
     * which has no foreign key: the actions that delete a container or a conversation remove
     * their bookmarks, and listing skips any target that is gone.
     */
    public function up(): void
    {
        Schema::create('bookmarks', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 10)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->string('bookmarkable_type', 32)->comment('container | conversation');
            $table->unsignedBigInteger('bookmarkable_id');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'bookmarkable_type', 'bookmarkable_id']);
            $table->index(['user_id', 'stack_id', 'sort_order']);
            $table->index('stack_id');
            $table->index(['bookmarkable_type', 'bookmarkable_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookmarks');
    }
};
