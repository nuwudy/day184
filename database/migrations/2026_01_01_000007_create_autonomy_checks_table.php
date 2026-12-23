<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('autonomy_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('check_date');
            $table->string('answer', 15); // yes | mostly | no
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'check_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('autonomy_checks');
    }
};
