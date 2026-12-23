<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10); // time | money
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->decimal('amount', 10, 2)->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamp('logged_at');
            $table->timestamps();

            $table->index(['user_id', 'logged_at']);
            $table->index(['user_id', 'type', 'logged_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logs');
    }
};
