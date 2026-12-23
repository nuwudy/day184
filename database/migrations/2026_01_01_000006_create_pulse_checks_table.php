<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pulse_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('day_number');
            $table->text('drained_most')->nullable();
            $table->text('felt_good')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'day_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pulse_checks');
    }
};
