<?php

namespace App\Livewire;

use App\Models\Tag;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Begin')]
class Onboarding extends Component
{
    public int $step = 1;

    public string $name = '';

    public string $currencySymbol = '₹';

    public string $timeTagInput = '';

    /** @var array<int, string> */
    public array $timeTags = [];

    public string $moneyTagInput = '';

    /** @var array<int, string> */
    public array $moneyTags = [];

    public string $cycleStartDate = '';

    public function mount(): void
    {
        $user = Auth::user();
        if ($user && ! $user->needsOnboarding()) {
            $this->redirect(route('today'));

            return;
        }

        $this->name = $user?->name ?? '';
        $this->currencySymbol = $user?->currency_symbol ?: '₹';
        $this->cycleStartDate = ($user?->cycle_start_date ?? now())->toDateString();
    }

    public function addTimeTag(?string $preset = null): void
    {
        $value = trim($preset ?? $this->timeTagInput);
        if ($value === '') {
            return;
        }

        $exists = collect($this->timeTags)->contains(fn (string $t) => mb_strtolower($t) === mb_strtolower($value));
        if (! $exists) {
            $this->timeTags[] = mb_substr($value, 0, 60);
        }

        if ($preset === null) {
            $this->timeTagInput = '';
        }
    }

    public function removeTimeTag(int $index): void
    {
        unset($this->timeTags[$index]);
        $this->timeTags = array_values($this->timeTags);
    }

    public function addMoneyTag(?string $preset = null): void
    {
        $value = trim($preset ?? $this->moneyTagInput);
        if ($value === '') {
            return;
        }

        $exists = collect($this->moneyTags)->contains(fn (string $t) => mb_strtolower($t) === mb_strtolower($value));
        if (! $exists) {
            $this->moneyTags[] = mb_substr($value, 0, 60);
        }

        if ($preset === null) {
            $this->moneyTagInput = '';
        }
    }

    public function removeMoneyTag(int $index): void
    {
        unset($this->moneyTags[$index]);
        $this->moneyTags = array_values($this->moneyTags);
    }

    public function nextStep(): void
    {
        if ($this->step === 1) {
            $this->validate([
                'name' => ['required', 'string', 'max:80'],
                'currencySymbol' => ['required', 'string', 'max:5'],
            ]);
        }

        if ($this->step === 2 && trim($this->timeTagInput) !== '') {
            $this->addTimeTag();
        }

        if ($this->step === 3 && trim($this->moneyTagInput) !== '') {
            $this->addMoneyTag();
        }

        if ($this->step < 4) {
            $this->step++;
        }
    }

    public function previousStep(): void
    {
        if ($this->step > 1) {
            $this->step--;
        }
    }

    public function complete(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'currencySymbol' => ['required', 'string', 'max:5'],
            'cycleStartDate' => ['required', 'date'],
        ]);

        $user = Auth::user();
        $user->update([
            'name' => trim($this->name),
            'currency_symbol' => trim($this->currencySymbol) ?: '₹',
            'cycle_start_date' => $this->cycleStartDate,
            'simulated_day' => null,
            'onboarding_completed_at' => now(),
        ]);

        foreach ($this->timeTags as $tagName) {
            Tag::firstOrCreate([
                'user_id' => $user->id,
                'name' => $tagName,
                'type' => 'time',
            ]);
        }

        foreach ($this->moneyTags as $tagName) {
            Tag::firstOrCreate([
                'user_id' => $user->id,
                'name' => $tagName,
                'type' => 'money',
            ]);
        }

        $this->redirect(route('today'));
    }

    public function render()
    {
        return view('livewire.onboarding');
    }
}
