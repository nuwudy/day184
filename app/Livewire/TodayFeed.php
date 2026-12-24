<?php

namespace App\Livewire;

use App\Models\AutonomyCheck;
use App\Models\Habit;
use App\Models\HabitCheckin;
use App\Models\LogEntry;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Today')]
class TodayFeed extends Component
{
    public string $selectedDate = '';

    public string $autonomyNote = '';

    public function mount(): void
    {
        $user = Auth::user();
        if ($user->needsOnboarding()) {
            $this->redirect(route('onboarding'));

            return;
        }

        $this->selectedDate = $user->effectiveDate()->toDateString();
        $this->loadAutonomyNote();
    }

    #[On('log-saved')]
    public function refreshFeed(): void
    {
        // Triggers re-render
    }

    public function previousDay(): void
    {
        $this->selectedDate = Carbon::parse($this->selectedDate)->subDay()->toDateString();
        $this->loadAutonomyNote();
    }

    public function nextDay(): void
    {
        $user = Auth::user();
        $next = Carbon::parse($this->selectedDate)->addDay();
        if ($next->lte($user->effectiveDate())) {
            $this->selectedDate = $next->toDateString();
            $this->loadAutonomyNote();
        }
    }

    public function goToToday(): void
    {
        $this->selectedDate = Auth::user()->effectiveDate()->toDateString();
        $this->loadAutonomyNote();
    }

    public function setHabitStatus(int $habitId, string $status): void
    {
        if (! in_array($status, ['normal', 'floor', 'rest'], true)) {
            return;
        }

        $user = Auth::user();
        $habit = Habit::query()
            ->where('user_id', $user->id)
            ->find($habitId);

        if (! $habit) {
            return;
        }

        HabitCheckin::updateOrCreate(
            [
                'habit_id' => $habit->id,
                'checkin_date' => $this->selectedDate,
            ],
            [
                'user_id' => $user->id,
                'status' => $status,
            ]
        );

        $this->dispatch('toast', message: 'Noted.');
    }

    public function saveAutonomy(string $answer): void
    {
        if (! in_array($answer, ['yes', 'mostly', 'no'], true)) {
            return;
        }

        $user = Auth::user();
        AutonomyCheck::updateOrCreate(
            [
                'user_id' => $user->id,
                'check_date' => $this->selectedDate,
            ],
            [
                'answer' => $answer,
                'note' => trim($this->autonomyNote) !== '' ? trim($this->autonomyNote) : null,
            ]
        );

        $this->dispatch('toast', message: 'Saved.');
    }

    protected function loadAutonomyNote(): void
    {
        $check = AutonomyCheck::query()
            ->where('user_id', Auth::id())
            ->whereDate('check_date', $this->selectedDate)
            ->first();

        $this->autonomyNote = $check?->note ?? '';
    }

    public function render()
    {
        $user = Auth::user();
        $date = Carbon::parse($this->selectedDate)->startOfDay();
        $effectiveToday = $user->effectiveDate();
        $isToday = $date->equalTo($effectiveToday);
        $isYesterday = $date->equalTo($effectiveToday->copy()->subDay());
        $selectedDayNumber = $user->dayNumberForDate($date);

        [$dayStartUtc, $dayEndUtc] = $user->localDayRangeUtc($this->selectedDate);

        $logs = LogEntry::query()
            ->with('tag')
            ->where('user_id', $user->id)
            ->whereBetween('logged_at', [$dayStartUtc, $dayEndUtc])
            ->orderBy('logged_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $timeLogs = $logs->where('type', 'time');
        $moneyLogs = $logs->where('type', 'money');

        $totalMinutes = (int) $timeLogs->sum('duration_minutes');
        $totalSpent = (float) $moneyLogs->filter(fn ($l) => ($l->money_direction ?? 'spent') === 'spent')->sum('amount');
        $totalEarned = (float) $moneyLogs->where('money_direction', 'earned')->sum('amount');
        $netMoney = $totalEarned - $totalSpent;

        $timeStrip = $timeLogs
            ->filter(fn ($l) => (int) $l->duration_minutes > 0)
            ->groupBy('tag_id')
            ->map(fn (Collection $items) => [
                'name' => $items->first()->tag?->name ?? 'Untagged',
                'minutes' => (int) $items->sum('duration_minutes'),
            ])
            ->sortByDesc('minutes')
            ->values();

        $moneyStrip = $moneyLogs
            ->groupBy(fn ($l) => ($l->money_direction ?? 'spent').'-'.$l->tag_id)
            ->map(fn (Collection $items) => [
                'name' => $items->first()->tag?->name ?? 'Untagged',
                'direction' => $items->first()->money_direction ?? 'spent',
                'amount' => (float) $items->sum('amount'),
            ])
            ->sortByDesc('amount')
            ->values();

        $phase = $user->currentPhase();
        $habits = $phase >= 3
            ? Habit::query()
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->orderBy('id')
                ->get()
            : collect();

        $checkinsByHabit = $habits->isNotEmpty()
            ? HabitCheckin::query()
                ->where('user_id', $user->id)
                ->whereDate('checkin_date', $this->selectedDate)
                ->pluck('status', 'habit_id')
            : collect();

        $autonomyCheck = $phase >= 5
            ? AutonomyCheck::query()
                ->where('user_id', $user->id)
                ->whereDate('check_date', $this->selectedDate)
                ->first()
            : null;

        return view('livewire.today-feed', [
            'user' => $user,
            'date' => $date,
            'isToday' => $isToday,
            'isYesterday' => $isYesterday,
            'selectedDayNumber' => $selectedDayNumber,
            'logs' => $logs,
            'totalMinutes' => $totalMinutes,
            'totalSpent' => $totalSpent,
            'totalEarned' => $totalEarned,
            'netMoney' => $netMoney,
            'timeStrip' => $timeStrip,
            'moneyStrip' => $moneyStrip,
            'phase' => $phase,
            'habits' => $habits,
            'checkinsByHabit' => $checkinsByHabit,
            'autonomyCheck' => $autonomyCheck,
        ]);
    }
}
