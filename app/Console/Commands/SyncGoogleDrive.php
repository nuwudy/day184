<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\GoogleDriveSyncService;
use Illuminate\Console\Command;
use Throwable;

class SyncGoogleDrive extends Command
{
    protected $signature = 'day184:sync-drive {--user= : Sync only a specific user ID}';

    protected $description = 'Sync Day 184 data and SQLite backup to Google Drive for connected users.';

    public function handle(GoogleDriveSyncService $drive): int
    {
        if (! $drive->isConfigured()) {
            $this->warn('Google Drive OAuth credentials are not configured in .env.');

            return self::SUCCESS;
        }

        $query = User::query()->whereNotNull('google_drive_token');

        if ($userId = $this->option('user')) {
            $query->where('id', $userId);
        } else {
            $query->where('auto_sync_enabled', true);
        }

        $users = $query->get();

        if ($users->isEmpty()) {
            $this->info('No eligible users with Google Drive auto-sync enabled.');

            return self::SUCCESS;
        }

        foreach ($users as $user) {
            try {
                $drive->sync($user);
                $this->info("Synced user #{$user->id} ({$user->email}) to Day184_Backups.");
            } catch (Throwable $e) {
                $this->error("Failed syncing user #{$user->id}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}
