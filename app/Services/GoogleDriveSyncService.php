<?php

namespace App\Services;

use App\Models\AutonomyCheck;
use App\Models\Habit;
use App\Models\HabitCheckin;
use App\Models\LogEntry;
use App\Models\PulseCheck;
use App\Models\Tag;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleDriveSyncService
{
    public const SCOPE = 'https://www.googleapis.com/auth/drive.file';

    public const FOLDER_NAME = 'Day184_Backups';

    public function isConfigured(): bool
    {
        return ! empty(config('services.google_drive.client_id'))
            && ! empty(config('services.google_drive.client_secret'));
    }

    public function isConnected(User $user): bool
    {
        return ! empty($user->google_drive_token['access_token'])
            || ! empty($user->google_drive_token['refresh_token']);
    }

    public function getAuthUrl(string $state): string
    {
        $params = http_build_query([
            'client_id' => config('services.google_drive.client_id'),
            'redirect_uri' => config('services.google_drive.redirect_uri'),
            'response_type' => 'code',
            'scope' => self::SCOPE,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ]);

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.$params;
    }

    public function exchangeCodeForToken(User $user, string $code): array
    {
        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => config('services.google_drive.client_id'),
            'client_secret' => config('services.google_drive.client_secret'),
            'redirect_uri' => config('services.google_drive.redirect_uri'),
            'grant_type' => 'authorization_code',
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Failed to exchange Google OAuth code: '.$response->body());
        }

        $data = $response->json();
        $token = [
            'access_token' => $data['access_token'],
            'refresh_token' => $data['refresh_token'] ?? ($user->google_drive_token['refresh_token'] ?? null),
            'expires_at' => now()->addSeconds((int) ($data['expires_in'] ?? 3600) - 60)->timestamp,
            'token_type' => $data['token_type'] ?? 'Bearer',
        ];

        $user->update(['google_drive_token' => $token]);

        return $token;
    }

    public function getValidAccessToken(User $user): string
    {
        $token = $user->google_drive_token;
        if (! is_array($token) || empty($token['access_token'])) {
            throw new RuntimeException('Google Drive is not connected.');
        }

        $expiresAt = (int) ($token['expires_at'] ?? 0);
        if ($expiresAt > now()->timestamp) {
            return $token['access_token'];
        }

        if (empty($token['refresh_token'])) {
            throw new RuntimeException('Google Drive session expired. Please reconnect.');
        }

        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id' => config('services.google_drive.client_id'),
            'client_secret' => config('services.google_drive.client_secret'),
            'refresh_token' => $token['refresh_token'],
            'grant_type' => 'refresh_token',
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Unable to refresh Google Drive token. Please reconnect.');
        }

        $data = $response->json();
        $token['access_token'] = $data['access_token'];
        $token['expires_at'] = now()->addSeconds((int) ($data['expires_in'] ?? 3600) - 60)->timestamp;

        $user->update(['google_drive_token' => $token]);

        return $token['access_token'];
    }

    public function ensureBackupFolder(User $user, string $accessToken): string
    {
        if ($user->google_drive_folder_id) {
            $check = Http::withToken($accessToken)
                ->get("https://www.googleapis.com/drive/v3/files/{$user->google_drive_folder_id}", [
                    'fields' => 'id,trashed',
                ]);

            if ($check->successful() && ! ($check->json('trashed') ?? false)) {
                return $user->google_drive_folder_id;
            }
        }

        // Search for existing Day184_Backups folder
        $search = Http::withToken($accessToken)->get('https://www.googleapis.com/drive/v3/files', [
            'q' => "name = '".self::FOLDER_NAME."' and mimeType = 'application/vnd.google-apps.folder' and trashed = false",
            'fields' => 'files(id, name)',
            'spaces' => 'drive',
        ]);

        if ($search->successful() && ! empty($search->json('files.0.id'))) {
            $folderId = $search->json('files.0.id');
            $user->update(['google_drive_folder_id' => $folderId]);

            return $folderId;
        }

        // Create folder
        $create = Http::withToken($accessToken)->post('https://www.googleapis.com/drive/v3/files', [
            'name' => self::FOLDER_NAME,
            'mimeType' => 'application/vnd.google-apps.folder',
        ]);

        if (! $create->successful()) {
            throw new RuntimeException('Failed to create Day184_Backups folder in Google Drive.');
        }

        $folderId = $create->json('id');
        $user->update(['google_drive_folder_id' => $folderId]);

        return $folderId;
    }

    public function buildExportPayload(User $user): array
    {
        return [
            'app' => 'Day 184',
            'version' => 1,
            'exported_at' => now()->toIso8601String(),
            'profile' => [
                'name' => $user->name,
                'currency_symbol' => $user->currency_symbol,
                'timezone' => $user->timezone,
                'cycle_start_date' => $user->cycle_start_date?->toDateString(),
                'onboarding_completed_at' => $user->onboarding_completed_at?->toIso8601String(),
            ],
            'tags' => $user->tags()->orderBy('id')->get()->map(fn (Tag $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'type' => $t->type,
                'audit_status' => $t->audit_status,
                'is_archived' => $t->is_archived,
            ])->values()->all(),
            'logs' => $user->logs()->orderBy('logged_at')->get()->map(fn (LogEntry $l) => [
                'tag_id' => $l->tag_id,
                'type' => $l->type,
                'duration_minutes' => $l->duration_minutes,
                'is_manual_duration' => (bool) $l->is_manual_duration,
                'amount' => $l->amount !== null ? (float) $l->amount : null,
                'money_direction' => $l->money_direction,
                'note' => $l->note,
                'logged_at' => $l->logged_at->toIso8601String(),
                'started_at' => $l->started_at?->toIso8601String(),
            ])->values()->all(),
            'habits' => $user->habits()->orderBy('id')->get()->map(fn (Habit $h) => [
                'id' => $h->id,
                'name' => $h->name,
                'category' => $h->category,
                'normal_target' => $h->normal_target,
                'floor_target' => $h->floor_target,
                'is_active' => $h->is_active,
                'created_on_day' => $h->created_on_day,
            ])->values()->all(),
            'habit_checkins' => $user->habitCheckins()->orderBy('checkin_date')->get()->map(fn (HabitCheckin $c) => [
                'habit_id' => $c->habit_id,
                'checkin_date' => $c->checkin_date->toDateString(),
                'status' => $c->status,
            ])->values()->all(),
            'pulse_checks' => $user->pulseChecks()->orderBy('day_number')->get()->map(fn (PulseCheck $p) => [
                'day_number' => $p->day_number,
                'drained_most' => $p->drained_most,
                'felt_good' => $p->felt_good,
            ])->values()->all(),
            'autonomy_checks' => $user->autonomyChecks()->orderBy('check_date')->get()->map(fn (AutonomyCheck $a) => [
                'check_date' => $a->check_date->toDateString(),
                'answer' => $a->answer,
                'note' => $a->note,
            ])->values()->all(),
        ];
    }

    public function sync(User $user): array
    {
        $accessToken = $this->getValidAccessToken($user);
        $folderId = $this->ensureBackupFolder($user, $accessToken);

        $jsonContent = json_encode($this->buildExportPayload($user), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $this->upsertFile($accessToken, $folderId, 'day184_data.json', 'application/json', $jsonContent);

        $sqlitePath = database_path('database.sqlite');
        $sqliteSynced = false;
        if (config('database.default') === 'sqlite' && file_exists($sqlitePath)) {
            $sqliteBytes = file_get_contents($sqlitePath);
            if ($sqliteBytes !== false) {
                $this->upsertFile($accessToken, $folderId, 'day184_backup.sqlite', 'application/x-sqlite3', $sqliteBytes);
                $sqliteSynced = true;
            }
        }

        $user->update(['last_synced_at' => now()]);

        return [
            'synced_at' => $user->fresh()->last_synced_at,
            'sqlite_synced' => $sqliteSynced,
        ];
    }

    public function restoreFromDrive(User $user): array
    {
        $accessToken = $this->getValidAccessToken($user);
        $folderId = $this->ensureBackupFolder($user, $accessToken);

        $fileId = $this->findFileId($accessToken, $folderId, 'day184_data.json');
        if (! $fileId) {
            throw new RuntimeException('No day184_data.json backup found in Day184_Backups.');
        }

        $download = Http::withToken($accessToken)
            ->get("https://www.googleapis.com/drive/v3/files/{$fileId}", ['alt' => 'media']);

        if (! $download->successful()) {
            throw new RuntimeException('Failed to download backup from Google Drive.');
        }

        $payload = json_decode($download->body(), true);
        if (! is_array($payload) || ($payload['app'] ?? null) !== 'Day 184') {
            throw new RuntimeException('Backup file format is invalid.');
        }

        return $this->importPayload($user, $payload);
    }

    public function importPayload(User $user, array $payload): array
    {
        return DB::transaction(function () use ($user, $payload) {
            $user->habitCheckins()->delete();
            $user->habits()->delete();
            $user->logs()->delete();
            $user->tags()->delete();
            $user->pulseChecks()->delete();
            $user->autonomyChecks()->delete();

            $profile = $payload['profile'] ?? [];
            $user->update([
                'name' => $profile['name'] ?? $user->name ?? '',
                'currency_symbol' => ($profile['currency_symbol'] ?? null) ?: ($user->currency_symbol ?: '₹'),
                'timezone' => $profile['timezone'] ?? $user->timezone,
                'cycle_start_date' => $profile['cycle_start_date'] ?? $user->cycle_start_date ?? now()->toDateString(),
                'onboarding_completed_at' => isset($profile['onboarding_completed_at'])
                    ? Carbon::parse($profile['onboarding_completed_at'])
                    : now(),
                'simulated_day' => null,
            ]);

            $tagMap = [];
            foreach ($payload['tags'] ?? [] as $t) {
                $created = Tag::create([
                    'user_id' => $user->id,
                    'name' => $t['name'],
                    'type' => $t['type'],
                    'audit_status' => $t['audit_status'] ?? null,
                    'is_archived' => (bool) ($t['is_archived'] ?? false),
                ]);
                $tagMap[$t['id']] = $created->id;
            }

            $logsCount = 0;
            foreach ($payload['logs'] ?? [] as $l) {
                $mappedTagId = $tagMap[$l['tag_id']] ?? null;
                if (! $mappedTagId) {
                    continue;
                }
                LogEntry::create([
                    'user_id' => $user->id,
                    'tag_id' => $mappedTagId,
                    'type' => $l['type'],
                    'duration_minutes' => $l['duration_minutes'] ?? null,
                    'is_manual_duration' => (bool) ($l['is_manual_duration'] ?? false),
                    'amount' => $l['amount'] ?? null,
                    'money_direction' => $l['money_direction'] ?? ($l['type'] === 'money' ? 'spent' : null),
                    'note' => $l['note'] ?? null,
                    'logged_at' => Carbon::parse($l['logged_at']),
                    'started_at' => isset($l['started_at']) ? Carbon::parse($l['started_at']) : null,
                ]);
                $logsCount++;
            }

            $habitMap = [];
            foreach ($payload['habits'] ?? [] as $h) {
                $created = Habit::create([
                    'user_id' => $user->id,
                    'name' => $h['name'],
                    'category' => $h['category'],
                    'normal_target' => $h['normal_target'],
                    'floor_target' => $h['floor_target'],
                    'is_active' => (bool) ($h['is_active'] ?? true),
                    'created_on_day' => (int) ($h['created_on_day'] ?? 22),
                ]);
                $habitMap[$h['id']] = $created->id;
            }

            foreach ($payload['habit_checkins'] ?? [] as $c) {
                $mappedHabitId = $habitMap[$c['habit_id']] ?? null;
                if (! $mappedHabitId) {
                    continue;
                }
                HabitCheckin::create([
                    'user_id' => $user->id,
                    'habit_id' => $mappedHabitId,
                    'checkin_date' => $c['checkin_date'],
                    'status' => $c['status'],
                ]);
            }

            foreach ($payload['pulse_checks'] ?? [] as $p) {
                PulseCheck::create([
                    'user_id' => $user->id,
                    'day_number' => (int) $p['day_number'],
                    'drained_most' => $p['drained_most'] ?? null,
                    'felt_good' => $p['felt_good'] ?? null,
                ]);
            }

            foreach ($payload['autonomy_checks'] ?? [] as $a) {
                AutonomyCheck::create([
                    'user_id' => $user->id,
                    'check_date' => $a['check_date'],
                    'answer' => $a['answer'],
                    'note' => $a['note'] ?? null,
                ]);
            }

            return [
                'tags' => count($tagMap),
                'logs' => $logsCount,
                'habits' => count($habitMap),
            ];
        });
    }

    protected function findFileId(string $accessToken, string $folderId, string $fileName): ?string
    {
        $response = Http::withToken($accessToken)->get('https://www.googleapis.com/drive/v3/files', [
            'q' => "name = '{$fileName}' and '{$folderId}' in parents and trashed = false",
            'fields' => 'files(id, name)',
            'spaces' => 'drive',
        ]);

        if (! $response->successful()) {
            return null;
        }

        return $response->json('files.0.id');
    }

    protected function upsertFile(string $accessToken, string $folderId, string $fileName, string $mimeType, string $contents): void
    {
        $existingId = $this->findFileId($accessToken, $folderId, $fileName);
        $boundary = 'day184_'.bin2hex(random_bytes(8));

        $metadata = $existingId
            ? ['name' => $fileName]
            : ['name' => $fileName, 'parents' => [$folderId]];

        $body = "--{$boundary}\r\n"
            ."Content-Type: application/json; charset=UTF-8\r\n\r\n"
            .json_encode($metadata)."\r\n"
            ."--{$boundary}\r\n"
            ."Content-Type: {$mimeType}\r\n\r\n"
            .$contents."\r\n"
            ."--{$boundary}--";

        $url = $existingId
            ? "https://www.googleapis.com/upload/drive/v3/files/{$existingId}?uploadType=multipart"
            : 'https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart';

        $request = Http::withToken($accessToken)
            ->withBody($body, "multipart/related; boundary={$boundary}");

        $response = $existingId ? $request->patch($url) : $request->post($url);

        if (! $response->successful()) {
            throw new RuntimeException("Failed to upload {$fileName} to Google Drive: ".$response->body());
        }
    }
}
