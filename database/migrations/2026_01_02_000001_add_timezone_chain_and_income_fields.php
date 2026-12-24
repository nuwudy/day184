<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('timezone', 64)->nullable()->after('currency_symbol');
        });

        Schema::table('logs', function (Blueprint $table) {
            $table->timestamp('started_at')->nullable()->after('logged_at');
            $table->boolean('is_manual_duration')->default(false)->after('duration_minutes');
            $table->string('money_direction', 10)->nullable()->after('amount'); // spent | earned
        });

        DB::table('logs')
            ->where('type', 'money')
            ->whereNull('money_direction')
            ->update(['money_direction' => 'spent']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('timezone');
        });

        Schema::table('logs', function (Blueprint $table) {
            $table->dropColumn(['started_at', 'is_manual_duration', 'money_direction']);
        });
    }
};
