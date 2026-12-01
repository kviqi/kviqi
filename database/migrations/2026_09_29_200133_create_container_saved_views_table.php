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
        Schema::create('container_views', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 8)->unique();
            $table->foreignId('container_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('layout')->comment('list | board');
            $table->json('filters');
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['container_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('container_views');
    }
};
