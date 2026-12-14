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
        Schema::create('stack_exports', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 10)->unique();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->comment('who started it; null once their account is deleted, until the purge removes it')->constrained()->nullOnDelete();
            $table->string('scope', 16);
            $table->string('status', 16);
            $table->string('disk')->nullable();
            $table->string('path')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->json('counts')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['stack_id', 'scope', 'status']);
            $table->index(['user_id', 'created_at']);
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stack_exports');
    }
};
