<?php

namespace App\Livewire;

use App\Models\Tag;
use App\Services\GoogleDriveSyncService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Title('Settings')]
class SettingsPage extends Component
{
    // Profile
    public string $name = '';

    public string $currencySymbol = '₹';

    public string $timezone = 'Asia/Kolkata';

    public string $cycleStartDate = '';

    // Tags
    public string $tagTab = 'time'; // time | money | income

    public string $newTagName = '';

    public ?int $renamingTagId = null;

    public string $renamingTagName = '';

    // Google Drive
    public bool $autoSyncEnabled = false;

    public bool $confirmRestore = false;

    public ?string $driveStatus = null;

    public ?string $driveError = null;

    // Developer Testing Mode
    public bool $showDevMode = false;

    public string $customSimDay = '';

    public bool $confirmReset = false;

    public function mount(): void
    {
        $user = Auth::user();
        if ($user->needsOnboarding()) {
            $this->redirect(route('onboarding'));

            return;
        }

        $this->name = $user->name;
        $this->currencySymbol = $user->currency_symbol ?: '₹';
        $this->timezone = $user->tz();
        $this->cycleStartDate = $user->cycleStartDate()->toDateString();
        $this->autoSyncEnabled = (bool) $user->auto_sync_enabled;
        $this->customSimDay = $user->simulated_day !== null ? (string) $user->simulated_day : '';
        $this->showDevMode = $user->simulated_day !== null;
        $this->driveStatus = session('drive_notice');
        $this->driveError = session('drive_error');
    }

    public function saveProfile(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'currencySymbol' => ['required', 'string', 'max:5'],
            'timezone' => ['required', 'timezone'],
            'cycleStartDate' => ['required', 'date'],
        ]);

        Auth::user()->update([
            'name' => trim($this->name),
            'currency_symbol' => trim($this->currencySymbol) ?: '₹',
            'timezone' => $this->timezone,
            'cycle_start_date' => $this->cycleStartDate,
        ]);

        $this->dispatch('toast', message: 'Profile saved.');
    }

    public function addTag(): void
    {
        $name = trim($this->newTagName);
        if ($name === '') {
            return;
        }

        $user = Auth::user();
        $exists = Tag::query()
            ->where('user_id', $user->id)
            ->where('type', $this->tagTab)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->first();

        if ($exists) {
            $exists->update(['is_archived' => false]);
        } else {
            Tag::create([
                'user_id' => $user->id,
                'name' => mb_substr($name, 0, 60),
                'type' => $this->tagTab,
            ]);
        }

        $this->newTagName = '';
        $this->dispatch('toast', message: 'Tag added.');
    }

    public function startRename(int $tagId): void
    {
        $tag = Tag::query()->where('user_id', Auth::id())->find($tagId);
        if (! $tag) {
            return;
        }

        $this->renamingTagId = $tag->id;
        $this->renamingTagName = $tag->name;
    }

    public function saveRename(): void
    {
        if (! $this->renamingTagId) {
            return;
        }

        $name = trim($this->renamingTagName);
        if ($name !== '') {
            Tag::query()
                ->where('user_id', Auth::id())
                ->where('id', $this->renamingTagId)
                ->update(['name' => mb_substr($name, 0, 60)]);
            $this->dispatch('toast', message: 'Tag renamed.');
        }

        $this->renamingTagId = null;
        $this->renamingTagName = '';
    }

    public function setAuditStatus(int $tagId, ?string $status): void
    {
        $tag = Tag::query()->where('user_id', Auth::id())->find($tagId);
        if (! $tag) {
            return;
        }

        $tag->update([
            'audit_status' => $tag->audit_status === $status ? null : $status,
        ]);
    }

    public function toggleArchiveTag(int $tagId): void
    {
        $tag = Tag::query()->where('user_id', Auth::id())->find($tagId);
        if (! $tag) {
            return;
        }

        $tag->update(['is_archived' => ! $tag->is_archived]);
        $this->dispatch('toast', message: $tag->is_archived ? 'Archived.' : 'Restored.');
    }

    public function toggleAutoSync(): void
    {
        $user = Auth::user();
        $this->autoSyncEnabled = ! $this->autoSyncEnabled;
        $user->update(['auto_sync_enabled' => $this->autoSyncEnabled]);
        $this->dispatch('toast', message: $this->autoSyncEnabled ? 'Auto-sync enabled.' : 'Auto-sync paused.');
    }

    public function syncNow(GoogleDriveSyncService $drive): void
    {
        $this->driveStatus = null;
        $this->driveError = null;

        try {
            $drive->sync(Auth::user());
            $this->driveStatus = 'Synced day184_data.json and day184_backup.sqlite to Day184_Backups.';
            $this->dispatch('toast', message: 'Synced to Google Drive.');
        } catch (Throwable $e) {
            $this->driveError = $e->getMessage();
        }
    }

    public function restoreFromDrive(GoogleDriveSyncService $drive): void
    {
        $this->driveStatus = null;
        $this->driveError = null;

        try {
            $stats = $drive->restoreFromDrive(Auth::user());
            $this->confirmRestore = false;
            $this->driveStatus = "Restored {$stats['logs']} logs, {$stats['tags']} tags, and {$stats['habits']} habits from Google Drive.";
            $this->dispatch('toast', message: 'Restored from Google Drive.');
        } catch (Throwable $e) {
            $this->driveError = $e->getMessage();
        }
    }

    public function disconnectDrive(): void
    {
        Auth::user()->update([
            'google_drive_token' => null,
            'google_drive_folder_id' => null,
            'auto_sync_enabled' => false,
        ]);
        $this->autoSyncEnabled = false;
        $this->driveStatus = 'Google Drive disconnected.';
        $this->dispatch('toast', message: 'Disconnected.');
    }

    public function setSimulatedDay(?int $day): void
    {
        $value = $day !== null ? max(1, min(184, $day)) : null;
        Auth::user()->update(['simulated_day' => $value]);
        $this->customSimDay = $value !== null ? (string) $value : '';
        $this->dispatch('toast', message: $value ? "Simulated Day {$value}." : 'Returned to real day.');
    }

    public function applyCustomSimDay(): void
    {
        if (trim($this->customSimDay) === '') {
            $this->setSimulatedDay(null);

            return;
        }

        $this->setSimulatedDay((int) $this->customSimDay);
    }

    public function resetToRealDayOne(): void
    {
        $user = Auth::user();

        DB::transaction(function () use ($user) {
            $user->habitCheckins()->delete();
            $user->habits()->delete();
            $user->logs()->delete();
            $user->pulseChecks()->delete();
            $user->autonomyChecks()->delete();
            $user->tags()->update(['audit_status' => null, 'is_archived' => false]);

            $user->update([
                'cycle_start_date' => now()->toDateString(),
                'simulated_day' => null,
            ]);
        });

        $this->cycleStartDate = now()->toDateString();
        $this->customSimDay = '';
        $this->confirmReset = false;
        $this->dispatch('toast', message: 'Reset to real Day 1.');
    }

    public function render(GoogleDriveSyncService $drive)
    {
        $user = Auth::user()->fresh();
        $tags = Tag::query()
            ->where('user_id', $user->id)
            ->where('type', $this->tagTab)
            ->orderBy('is_archived')
            ->orderBy('name')
            ->get();

        return view('livewire.settings-page', [
            'user' => $user,
            'tags' => $tags,
            'driveConfigured' => $drive->isConfigured(),
            'driveConnected' => $drive->isConnected($user),
            'singleUserMode' => filter_var(env('DAY184_SINGLE_USER', true), FILTER_VALIDATE_BOOL),
        ]);
    }
}
