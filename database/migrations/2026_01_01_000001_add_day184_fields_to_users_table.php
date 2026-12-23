<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('currency_symbol', 10)->default('₹')->after('password');
            $table->date('cycle_start_date')->nullable()->after('currency_symbol');
            $table->unsignedSmallInteger('simulated_day')->nullable()->after('cycle_start_date');
            $table->json('google_drive_token')->nullable()->after('simulated_day');
            $table->string('google_drive_folder_id')->nullable()->after('google_drive_token');
            $table->boolean('auto_sync_enabled')->default(false)->after('google_drive_folder_id');
            $table->timestamp('last_synced_at')->nullable()->after('auto_sync_enabled');
            $table->timestamp('onboarding_completed_at')->nullable()->after('last_synced_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'currency_symbol',
                'cycle_start_date',
                'simulated_day',
                'google_drive_token',
                'google_drive_folder_id',
                'auto_sync_enabled',
                'last_synced_at',
                'onboarding_completed_at',
            ]);
        });
    }
};
