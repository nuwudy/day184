<?php

namespace App\Livewire;

use App\Models\AutonomyCheck;
use App\Models\Habit;
use App\Models\Tag;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Grow')]
class GrowTab extends Component
{
    public bool $showForm = false;

    public ?int $editingHabitId = null;

    public string $name = '';

    public string $category = 'physical'; // mental | physical

    public string $normalTarget = '';

    public string $floorTarget = '';

    public string $autonomyNote = '';

    public function mount(): void
    {
        $user = Auth::user();
        if ($user->needsOnboarding()) {
            $this->redirect(route('onboarding'));

            return;
        }

        if ($user->currentPhase() >= 5) {
            $check = AutonomyCheck::query()
                ->where('user_id', $user->id)
                ->whereDate('check_date', $user->effectiveDate()->toDateString())
                ->first();
            $this->autonomyNote = $check?->note ?? '';
        }
    }

    public function openCreate(): void
    {
        $user = Auth::user();
        $activeCount = Habit::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->count();

        if ($activeCount >= $user->habitCap()) {
            $this->dispatch('toast', message: "Active habit cap ({$user->habitCap()}) reached for Phase {$user->currentPhase()}.");

            return;
        }

        $this->resetValidation();
        $this->editingHabitId = null;
        $this->name = '';
        $this->normalTarget = '';
        $this->floorTarget = '';

        // In Phase 3, preselect the missing category (1 Mental, 1 Physical)
        if ($user->currentPhase() === 3) {
            $hasMental = Habit::query()->where('user_id', $user->id)->where('is_active', true)->where('category', 'mental')->exists();
            $this->category = $hasMental ? 'physical' : 'mental';
        } else {
            $this->category = 'physical';
        }

        $this->showForm = true;
    }

    public function openEdit(int $habitId): void
    {
        $habit = Habit::query()->where('user_id', Auth::id())->find($habitId);
        if (! $habit) {
            return;
        }

        $this->resetValidation();
        $this->editingHabitId = $habit->id;
        $this->name = $habit->name;
        $this->category = $habit->category;
        $this->normalTarget = $habit->normal_target;
        $this->floorTarget = $habit->floor_target;
        $this->showForm = true;
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->editingHabitId = null;
    }

    public function saveHabit(): void
    {
        $user = Auth::user();
        $phase = $user->currentPhase();
        $cap = $user->habitCap();

        if ($phase < 3) {
            return;
        }

        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', 'in:mental,physical'],
            'normalTarget' => ['required', 'string', 'max:140'],
            'floorTarget' => ['required', 'string', 'max:140'],
        ]);

        if (! $this->editingHabitId) {
            $activeHabits = Habit::query()
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->get();

            if ($activeHabits->count() >= $cap) {
                $this->addError('name', "You can have at most {$cap} active habits in Phase {$phase}.");

                return;
            }

            if ($phase === 3 && $activeHabits->contains('category', $this->category)) {
                $other = $this->category === 'mental' ? 'Physical' : 'Mental';
                $this->addError('category', "Phase 3 balances 1 Mental and 1 Physical habit. Add a {$other} habit next.");

                return;
            }

            Habit::create([
                'user_id' => $user->id,
                'name' => trim($this->name),
                'category' => $this->category,
                'normal_target' => trim($this->normalTarget),
                'floor_target' => trim($this->floorTarget),
                'is_active' => true,
                'created_on_day' => $user->currentDay(),
            ]);

            $this->dispatch('toast', message: 'Habit added.');
        } else {
            $habit = Habit::query()->where('user_id', $user->id)->find($this->editingHabitId);
            if ($habit) {
                $habit->update([
                    'name' => trim($this->name),
                    'category' => $this->category,
                    'normal_target' => trim($this->normalTarget),
                    'floor_target' => trim($this->floorTarget),
                ]);
                $this->dispatch('toast', message: 'Habit updated.');
            }
        }

        $this->showForm = false;
        $this->editingHabitId = null;
    }

    public function toggleActive(int $habitId): void
    {
        $user = Auth::user();
        $habit = Habit::query()->where('user_id', $user->id)->find($habitId);
        if (! $habit) {
            return;
        }

        if (! $habit->is_active) {
            $activeCount = Habit::query()->where('user_id', $user->id)->where('is_active', true)->count();
            if ($activeCount >= $user->habitCap()) {
                $this->dispatch('toast', message: "Active cap ({$user->habitCap()}) reached.");

                return;
            }
        }

        $habit->update(['is_active' => ! $habit->is_active]);
        $this->dispatch('toast', message: $habit->is_active ? 'Reactivated.' : 'Paused.');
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
                'check_date' => $user->effectiveDate()->toDateString(),
            ],
            [
                'answer' => $answer,
                'note' => trim($this->autonomyNote) !== '' ? trim($this->autonomyNote) : null,
            ]
        );

        $this->dispatch('toast', message: 'Saved.');
    }

    public function render()
    {
        $user = Auth::user();
        $phase = $user->currentPhase();
        $currentDay = $user->currentDay();
        $cap = $user->habitCap();

        $unnecessaryTags = $phase === 2
            ? Tag::query()
                ->where('user_id', $user->id)
                ->where('is_archived', false)
                ->where('audit_status', 'unnecessary')
                ->orderBy('type')
                ->orderBy('name')
                ->get()
            : collect();

        $habits = $phase >= 3
            ? Habit::query()
                ->where('user_id', $user->id)
                ->orderByDesc('is_active')
                ->orderBy('id')
                ->get()
            : collect();

        $todayAutonomy = $phase >= 5
            ? AutonomyCheck::query()
                ->where('user_id', $user->id)
                ->whereDate('check_date', $user->effectiveDate()->toDateString())
                ->first()
            : null;

        return view('livewire.grow-tab', [
            'user' => $user,
            'phase' => $phase,
            'currentDay' => $currentDay,
            'cap' => $cap,
            'unnecessaryTags' => $unnecessaryTags,
            'activeHabits' => $habits->where('is_active', true),
            'pausedHabits' => $habits->where('is_active', false),
            'todayAutonomy' => $todayAutonomy,
        ]);
    }
}
