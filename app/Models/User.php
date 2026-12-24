<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'currency_symbol',
        'timezone',
        'cycle_start_date',
        'simulated_day',
        'google_drive_token',
        'google_drive_folder_id',
        'auto_sync_enabled',
        'last_synced_at',
        'onboarding_completed_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'google_drive_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'cycle_start_date' => 'date',
            'simulated_day' => 'integer',
            'google_drive_token' => 'array',
            'auto_sync_enabled' => 'boolean',
            'last_synced_at' => 'datetime',
            'onboarding_completed_at' => 'datetime',
        ];
    }

    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(LogEntry::class);
    }

    public function habits(): HasMany
    {
        return $this->hasMany(Habit::class);
    }

    public function habitCheckins(): HasMany
    {
        return $this->hasMany(HabitCheckin::class);
    }

    public function pulseChecks(): HasMany
    {
        return $this->hasMany(PulseCheck::class);
    }

    public function autonomyChecks(): HasMany
    {
        return $this->hasMany(AutonomyCheck::class);
    }

    public function needsOnboarding(): bool
    {
        return $this->onboarding_completed_at === null;
    }

    public function tz(): string
    {
        return $this->timezone ?: config('app.timezone', 'UTC');
    }

    public function localNow(): Carbon
    {
        return now($this->tz());
    }

    public function toLocal(Carbon $dt): Carbon
    {
        return $dt->copy()->setTimezone($this->tz());
    }

    public function localDayRangeUtc(string $localDate): array
    {
        $startLocal = Carbon::parse($localDate, $this->tz())->startOfDay();
        $endLocal = $startLocal->copy()->endOfDay();

        return [$startLocal->utc(), $endLocal->utc()];
    }

    public function cycleStartDate(): Carbon
    {
        return ($this->cycle_start_date ?? $this->localNow())->copy()->startOfDay();
    }

    public function currentDay(): int
    {
        if ($this->simulated_day !== null) {
            return max(1, min(184, (int) $this->simulated_day));
        }

        if ($this->cycle_start_date === null) {
            return 1;
        }

        $diff = (int) $this->cycle_start_date->copy()->startOfDay()->diffInDays($this->localNow()->startOfDay(), false) + 1;

        return max(1, min(184, $diff));
    }

    public function effectiveDate(): Carbon
    {
        if ($this->simulated_day !== null) {
            return $this->cycleStartDate()->addDays($this->currentDay() - 1);
        }

        return $this->localNow()->startOfDay();
    }

    public function dateForDay(int $dayNumber): Carbon
    {
        return $this->cycleStartDate()->addDays(max(1, min(184, $dayNumber)) - 1);
    }

    public function dayNumberForDate(Carbon $date): int
    {
        return (int) $this->cycleStartDate()->diffInDays($date->copy()->startOfDay(), false) + 1;
    }

    public function currentPhase(): int
    {
        $day = $this->currentDay();

        return match (true) {
            $day <= 14 => 1,
            $day <= 21 => 2,
            $day <= 88 => 3,
            $day <= 155 => 4,
            default => 5,
        };
    }

    public function currentPhaseName(): string
    {
        return match ($this->currentPhase()) {
            1 => 'The Mirror',
            2 => 'The Audit',
            3 => 'First Habits',
            4 => 'Expansion',
            5 => 'Autonomy',
        };
    }

    public function habitCap(): int
    {
        return match ($this->currentPhase()) {
            1, 2 => 0,
            3 => 2,
            default => 4,
        };
    }

    public function latestPulseMilestone(): ?int
    {
        $day = $this->currentDay();
        if ($day < 14) {
            return null;
        }

        return (int) (floor($day / 14) * 14);
    }

    public function formatMoney(float|int|string|null $amount): string
    {
        $value = (float) ($amount ?? 0);
        $formatted = fmod($value, 1.0) === 0.0
            ? number_format($value, 0)
            : number_format($value, 2);

        return ($this->currency_symbol ?: '₹').$formatted;
    }

    public static function formatDuration(int $minutes): string
    {
        if ($minutes < 60) {
            return $minutes.'m';
        }

        $hours = intdiv($minutes, 60);
        $rem = $minutes % 60;

        return $rem > 0 ? "{$hours}h {$rem}m" : "{$hours}h";
    }
}
