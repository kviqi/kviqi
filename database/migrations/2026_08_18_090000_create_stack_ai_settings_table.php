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
        Schema::create('stack_ai_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->boolean('enabled')->default(false);
            $table->string('provider')->default('gemini');
            $table->string('model')->default('gemini-3.6-flash');
            $table->text('api_key')->nullable();
            $table->timestamps();

            $table->unique('stack_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stack_ai_settings');
    }
};
