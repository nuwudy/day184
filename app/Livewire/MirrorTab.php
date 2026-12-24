<?php

namespace App\Livewire;

use App\Models\AutonomyCheck;
use App\Models\HabitCheckin;
use App\Models\LogEntry;
use App\Models\PulseCheck;
use App\Models\Tag;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Mirror')]
class MirrorTab extends Component
{
    public string $range = 'last_7'; // last_7 | first_14 | last_14 | all

    public string $pulseDrainedMost = '';

    public string $pulseFeltGood = '';

    public bool $showPulseHistory = false;

    public function mount(): void
    {
        $user = Auth::user();
        if ($user->needsOnboarding()) {
            $this->redirect(route('onboarding'));

            return;
        }

        if ($user->currentPhase() === 2) {
            $this->range = 'first_14';
        }

        $milestone = $user->latestPulseMilestone();
        if ($milestone) {
            $existing = PulseCheck::query()
                ->where('user_id', $user->id)
                ->where('day_number', $milestone)
                ->first();

            if ($existing) {
                $this->pulseDrainedMost = $existing->drained_most ?? '';
                $this->pulseFeltGood = $existing->felt_good ?? '';
            }
        }
    }

    #[On('log-saved')]
    public function refreshMirror(): void
    {
        // Re-render
    }

    public function setRange(string $range): void
    {
        if (in_array($range, ['last_7', 'first_14', 'last_14', 'all'], true)) {
            $this->range = $range;
        }
    }

    public function setAuditStatus(int $tagId, ?string $status): void
    {
        if ($status !== null && ! in_array($status, ['essential', 'unnecessary'], true)) {
            return;
        }

        $tag = Tag::query()
            ->where('user_id', Auth::id())
            ->find($tagId);

        if (! $tag) {
            return;
        }

        $tag->update([
            'audit_status' => $tag->audit_status === $status ? null : $status,
        ]);

        $this->dispatch('toast', message: 'Updated.');
    }

    public function savePulseCheck(): void
    {
        $user = Auth::user();
        $milestone = $user->latestPulseMilestone();
        if (! $milestone) {
            return;
        }

        PulseCheck::updateOrCreate(
            [
                'user_id' => $user->id,
                'day_number' => $milestone,
            ],
            [
                'drained_most' => trim($this->pulseDrainedMost) !== '' ? trim($this->pulseDrainedMost) : null,
                'felt_good' => trim($this->pulseFeltGood) !== '' ? trim($this->pulseFeltGood) : null,
            ]
        );

        $this->dispatch('toast', message: "Day {$milestone} pulse saved.");
    }

    /**
     * @return array<int, array{day: int, date: string, state: string, is_today: bool}>
     */
    protected function buildDotGrid(User $user): array
    {
        $start = $user->cycleStartDate();
        $end = $start->copy()->addDays(183)->endOfDay();
        $currentDay = $user->currentDay();

        $loggedDates = LogEntry::query()
            ->where('user_id', $user->id)
            ->whereBetween('logged_at', [$start->copy()->subDay(), $end->copy()->addDay()])
            ->get(['logged_at'])
            ->map(fn ($l) => $user->toLocal($l->logged_at)->toDateString())
            ->unique()
            ->flip();

        $checkinsByDate = HabitCheckin::query()
            ->where('user_id', $user->id)
            ->whereBetween('checkin_date', [$start->toDateString(), $end->toDateString()])
            ->get(['checkin_date', 'status'])
            ->groupBy(fn ($c) => $c->checkin_date->toDateString());

        $dots = [];
        for ($day = 1; $day <= 184; $day++) {
            $dateStr = $start->copy()->addDays($day - 1)->toDateString();

            if ($day > $currentDay) {
                $state = 'future';
            } else {
                $dayCheckins = $checkinsByDate->get($dateStr, collect());
                $hasNormal = $dayCheckins->contains('status', 'normal');
                $hasFloor = $dayCheckins->contains('status', 'floor');
                $hasRest = $dayCheckins->contains('status', 'rest');
                $hasLog = $loggedDates->has($dateStr);

                if ($hasNormal) {
                    $state = 'solid';
                } elseif ($hasFloor) {
                    $state = 'half';
                } elseif ($hasLog && ! $hasRest) {
                    $state = 'solid';
                } elseif ($hasLog && $hasRest) {
                    $state = 'solid';
                } else {
                    $state = 'hollow';
                }
            }

            $dots[] = [
                'day' => $day,
                'date' => $dateStr,
                'state' => $state,
                'is_today' => $day === $currentDay,
            ];
        }

        return $dots;
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    protected function resolveDateRange(User $user): array
    {
        $effectiveToday = $user->effectiveDate();
        $start = $user->cycleStartDate();

        return match ($this->range) {
            'last_7' => [$effectiveToday->copy()->subDays(6)->startOfDay(), $effectiveToday->copy()->endOfDay()],
            'first_14' => [$start->copy()->startOfDay(), $start->copy()->addDays(13)->endOfDay()],
            'last_14' => [$effectiveToday->copy()->subDays(13)->startOfDay(), $effectiveToday->copy()->endOfDay()],
            default => [null, null],
        };
    }

    /**
     * @return array{time: Collection, money: Collection, total_minutes: int, total_money: float, unnecessary_minutes: int, unnecessary_money: float}
     */
    protected function summarizeWindow(User $user, ?Carbon $from, ?Carbon $to): array
    {
        $query = LogEntry::query()
            ->with('tag')
            ->where('user_id', $user->id);

        if ($from && $to) {
            $query->whereBetween('logged_at', [$from, $to]);
        }

        $logs = $query->get();

        $timeGrouped = $logs->where('type', 'time')
            ->groupBy('tag_id')
            ->map(function (Collection $items) {
                $tag = $items->first()->tag;

                return [
                    'tag_id' => $tag?->id,
                    'name' => $tag?->name ?? 'Untagged',
                    'audit_status' => $tag?->audit_status,
                    'value' => (int) $items->sum('duration_minutes'),
                    'count' => $items->count(),
                ];
            })
            ->sortByDesc('value')
            ->values();

        $moneyGrouped = $logs->where('type', 'money')
            ->filter(fn ($l) => ($l->money_direction ?? 'spent') === 'spent')
            ->groupBy('tag_id')
            ->map(function (Collection $items) {
                $tag = $items->first()->tag;

                return [
                    'tag_id' => $tag?->id,
                    'name' => $tag?->name ?? 'Untagged',
                    'audit_status' => $tag?->audit_status,
                    'value' => (float) $items->sum('amount'),
                    'count' => $items->count(),
                ];
            })
            ->sortByDesc('value')
            ->values();

        $incomeGrouped = $logs->where('type', 'money')
            ->where('money_direction', 'earned')
            ->groupBy('tag_id')
            ->map(function (Collection $items) {
                $tag = $items->first()->tag;

                return [
                    'tag_id' => $tag?->id,
                    'name' => $tag?->name ?? 'Untagged',
                    'value' => (float) $items->sum('amount'),
                    'count' => $items->count(),
                ];
            })
            ->sortByDesc('value')
            ->values();

        return [
            'time' => $timeGrouped,
            'money' => $moneyGrouped,
            'income' => $incomeGrouped,
            'total_minutes' => (int) $timeGrouped->sum('value'),
            'total_money' => (float) $moneyGrouped->sum('value'),
            'total_earned' => (float) $incomeGrouped->sum('value'),
            'unnecessary_minutes' => (int) $timeGrouped->where('audit_status', 'unnecessary')->sum('value'),
            'unnecessary_money' => (float) $moneyGrouped->where('audit_status', 'unnecessary')->sum('value'),
        ];
    }

    public function render()
    {
        $user = Auth::user();
        $phase = $user->currentPhase();
        $currentDay = $user->currentDay();
        $start = $user->cycleStartDate();
        $effectiveToday = $user->effectiveDate();

        $dots = $this->buildDotGrid($user);
        [$from, $to] = $this->resolveDateRange($user);
        $breakdown = $this->summarizeWindow($user, $from, $to);

        // First 14 days baseline (for Phase 2 Audit, Phase 4 Comparison, Phase 5 Proof)
        $first14 = $phase >= 2
            ? $this->summarizeWindow($user, $start->copy()->startOfDay(), $start->copy()->addDays(13)->endOfDay())
            : null;

        // Last 14 days (for Phase 4 Comparison & Phase 5 Proof)
        $last14 = $phase >= 4
            ? $this->summarizeWindow($user, $effectiveToday->copy()->subDays(13)->startOfDay(), $effectiveToday->copy()->endOfDay())
            : null;

        $allTags = $phase >= 2
            ? Tag::query()
                ->where('user_id', $user->id)
                ->where('is_archived', false)
                ->whereIn('type', ['time', 'money'])
                ->orderBy('type')
                ->orderBy('name')
                ->get()
            : collect();

        $pulseMilestone = $user->latestPulseMilestone();
        $pulseChecks = PulseCheck::query()
            ->where('user_id', $user->id)
            ->orderByDesc('day_number')
            ->get();

        $proofStats = null;
        if ($phase >= 5 && $currentDay >= 184) {
            $solidDays = collect($dots)->where('state', 'solid')->count();
            $halfDays = collect($dots)->where('state', 'half')->count();
            $autonomyYes = AutonomyCheck::query()
                ->where('user_id', $user->id)
                ->whereIn('answer', ['yes', 'mostly'])
                ->count();
            $autonomyTotal = AutonomyCheck::query()
                ->where('user_id', $user->id)
                ->count();

            $proofStats = [
                'solid_days' => $solidDays,
                'half_days' => $halfDays,
                'total_logs' => LogEntry::query()->where('user_id', $user->id)->count(),
                'autonomy_yes' => $autonomyYes,
                'autonomy_total' => $autonomyTotal,
            ];
        }

        return view('livewire.mirror-tab', [
            'user' => $user,
            'phase' => $phase,
            'currentDay' => $currentDay,
            'dots' => $dots,
            'breakdown' => $breakdown,
            'first14' => $first14,
            'last14' => $last14,
            'allTags' => $allTags,
            'pulseMilestone' => $pulseMilestone,
            'pulseChecks' => $pulseChecks,
            'proofStats' => $proofStats,
        ]);
    }
}
