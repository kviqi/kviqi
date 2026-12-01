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
        Schema::create('stack_github_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stack_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('token')->nullable();
            $table->string('token_login')->nullable();
            $table->timestamp('token_verified_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stack_github_settings');
    }
};
