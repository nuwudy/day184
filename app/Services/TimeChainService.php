<?php

namespace App\Services;

use App\Models\LogEntry;
use App\Models\User;
use Carbon\Carbon;

class TimeChainService
{
    /**
     * Maximum gap (in minutes) before treating a time log as a fresh chain anchor (24h).
     */
    public const MAX_CHAIN_GAP_MINUTES = 1440;

    /**
     * Find the immediately preceding Time log before the given UTC timestamp.
     */
    public function previousTimeLog(User $user, Carbon $loggedAtUtc, ?int $excludeLogId = null): ?LogEntry
    {
        return LogEntry::query()
            ->where('user_id', $user->id)
            ->where('type', 'time')
            ->where('logged_at', '<', $loggedAtUtc)
            ->when($excludeLogId, fn ($q) => $q->where('id', '!=', $excludeLogId))
            ->orderByDesc('logged_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Find the immediately following Time log after the given UTC timestamp.
     */
    public function nextTimeLog(User $user, Carbon $loggedAtUtc, ?int $excludeLogId = null): ?LogEntry
    {
        return LogEntry::query()
            ->where('user_id', $user->id)
            ->where('type', 'time')
            ->where('logged_at', '>', $loggedAtUtc)
            ->when($excludeLogId, fn ($q) => $q->where('id', '!=', $excludeLogId))
            ->orderBy('logged_at')
            ->orderBy('id')
            ->first();
    }

    /**
     * Preview the auto-detected start time & duration for a Time log ending at $loggedAtUtc.
     *
     * @return array{previous: ?LogEntry, started_at: ?Carbon, duration_minutes: int}
     */
    public function previewAutoSpan(User $user, Carbon $loggedAtUtc, ?int $excludeLogId = null): array
    {
        $prev = $this->previousTimeLog($user, $loggedAtUtc, $excludeLogId);

        if (! $prev) {
            return [
                'previous' => null,
                'started_at' => null,
                'duration_minutes' => 0,
            ];
        }

        $diffMinutes = (int) round($prev->logged_at->diffInMinutes($loggedAtUtc, false));

        if ($diffMinutes <= 0 || $diffMinutes > self::MAX_CHAIN_GAP_MINUTES) {
            return [
                'previous' => $prev,
                'started_at' => null,
                'duration_minutes' => 0,
            ];
        }

        return [
            'previous' => $prev,
            'started_at' => $prev->logged_at->copy(),
            'duration_minutes' => $diffMinutes,
        ];
    }

    /**
     * Save or update a Time entry and automatically recalculate the next entry's duration
     * if it was auto-chained (so backfilling a missed activity splits the chain cleanly).
     */
    public function saveTimeLog(
        User $user,
        int $tagId,
        Carbon $loggedAtUtc,
        bool $isManual,
        ?int $manualMinutes,
        ?string $note,
        ?int $editingLogId = null
    ): LogEntry {
        $oldNextLog = null;

        if ($editingLogId) {
            $existing = LogEntry::query()
                ->where('user_id', $user->id)
                ->find($editingLogId);

            if ($existing && $existing->type === 'time') {
                $oldNextLog = $this->nextTimeLog($user, $existing->logged_at, $existing->id);
            }
        }

        if ($isManual) {
            $minutes = max(0, min(self::MAX_CHAIN_GAP_MINUTES, (int) ($manualMinutes ?? 0)));
            $startedAt = $minutes > 0 ? $loggedAtUtc->copy()->subMinutes($minutes) : null;
        } else {
            $span = $this->previewAutoSpan($user, $loggedAtUtc, $editingLogId);
            $minutes = $span['duration_minutes'];
            $startedAt = $span['started_at'];
        }

        $payload = [
            'user_id' => $user->id,
            'tag_id' => $tagId,
            'type' => 'time',
            'duration_minutes' => $minutes,
            'is_manual_duration' => $isManual,
            'amount' => null,
            'money_direction' => null,
            'note' => $note,
            'logged_at' => $loggedAtUtc,
            'started_at' => $startedAt,
        ];

        if ($editingLogId) {
            $log = LogEntry::query()->where('user_id', $user->id)->findOrFail($editingLogId);
            $log->update($payload);
        } else {
            $log = LogEntry::create($payload);
        }

        // Recalculate the next entry after the new timestamp (handles mid-day backfill!)
        $newNextLog = $this->nextTimeLog($user, $log->logged_at, $log->id);
        if ($newNextLog) {
            $this->recalculateEntry($user, $newNextLog);
        }

        // If editing moved this entry's timestamp, also recalculate the old next entry
        if ($oldNextLog && (! $newNextLog || $oldNextLog->id !== $newNextLog->id)) {
            $this->recalculateEntry($user, $oldNextLog);
        }

        return $log;
    }

    /**
     * Delete a Time entry and recalculate the following entry so the chain stays seamless.
     */
    public function deleteTimeLog(User $user, LogEntry $log): void
    {
        $nextLog = $log->type === 'time'
            ? $this->nextTimeLog($user, $log->logged_at, $log->id)
            : null;

        $log->delete();

        if ($nextLog) {
            $this->recalculateEntry($user, $nextLog);
        }
    }

    /**
     * Recalculate a single auto-chained Time entry based on its immediately preceding Time entry.
     */
    public function recalculateEntry(User $user, LogEntry $entry): void
    {
        if ($entry->type !== 'time' || $entry->is_manual_duration) {
            return;
        }

        $span = $this->previewAutoSpan($user, $entry->logged_at, $entry->id);

        $entry->update([
            'started_at' => $span['started_at'],
            'duration_minutes' => $span['duration_minutes'],
        ]);
    }
}
