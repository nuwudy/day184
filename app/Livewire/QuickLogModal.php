<?php

namespace App\Livewire;

use App\Models\LogEntry;
use App\Models\Tag;
use App\Services\TimeChainService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class QuickLogModal extends Component
{
    public bool $open = false;

    public ?int $editingLogId = null;

    public string $type = 'time'; // time | money

    public string $moneyDirection = 'spent'; // spent | earned

    public ?int $selectedTagId = null;

    public string $newTagName = '';

    public bool $useManualDuration = false;

    public ?int $durationMinutes = 30;

    public string $amount = '';

    public string $note = '';

    public string $loggedAt = '';

    #[On('open-quick-log')]
    public function openModal(?string $date = null, string $type = 'time'): void
    {
        $user = Auth::user();
        $tz = $user->tz();

        $this->resetValidation();
        $this->editingLogId = null;
        $this->type = in_array($type, ['time', 'money'], true) ? $type : 'time';
        $this->moneyDirection = 'spent';
        $this->selectedTagId = null;
        $this->newTagName = '';
        $this->useManualDuration = false;
        $this->durationMinutes = 30;
        $this->amount = '';
        $this->note = '';

        $localNow = $user->localNow();
        $baseLocal = $date
            ? Carbon::parse($date, $tz)->setTime($localNow->hour, $localNow->minute)
            : $localNow;

        $this->loggedAt = $baseLocal->format('Y-m-d\TH:i');
        $this->open = true;
    }

    #[On('edit-log')]
    public function openEdit(int $logId): void
    {
        $user = Auth::user();
        $log = LogEntry::query()
            ->where('user_id', $user->id)
            ->find($logId);

        if (! $log) {
            return;
        }

        $this->resetValidation();
        $this->editingLogId = $log->id;
        $this->type = $log->type;
        $this->moneyDirection = $log->money_direction ?: 'spent';
        $this->selectedTagId = $log->tag_id;
        $this->newTagName = '';
        $this->useManualDuration = (bool) $log->is_manual_duration;
        $this->durationMinutes = $log->duration_minutes ?? 30;
        $this->amount = $log->amount !== null ? rtrim(rtrim((string) $log->amount, '0'), '.') : '';
        $this->note = $log->note ?? '';
        $this->loggedAt = $user->toLocal($log->logged_at)->format('Y-m-d\TH:i');
        $this->open = true;
    }

    public function setType(string $type): void
    {
        if (! in_array($type, ['time', 'money'], true)) {
            return;
        }

        $this->type = $type;
        $this->selectedTagId = null;
        $this->newTagName = '';
        $this->resetValidation();
    }

    public function setMoneyDirection(string $direction): void
    {
        if (! in_array($direction, ['spent', 'earned'], true)) {
            return;
        }

        $this->moneyDirection = $direction;
        $this->selectedTagId = null;
        $this->newTagName = '';
        $this->resetValidation();
    }

    public function selectTag(int $tagId): void
    {
        $this->selectedTagId = $tagId;
        $this->newTagName = '';
    }

    public function pickSuggestedTag(string $name): void
    {
        $this->selectedTagId = null;
        $this->newTagName = $name;
    }

    public function toggleManualDuration(): void
    {
        $this->useManualDuration = ! $this->useManualDuration;
    }

    public function setDuration(int $minutes): void
    {
        $this->useManualDuration = true;
        $this->durationMinutes = $minutes;
    }

    public function close(): void
    {
        $this->open = false;
    }

    protected function activeTagType(): string
    {
        if ($this->type === 'time') {
            return 'time';
        }

        return $this->moneyDirection === 'earned' ? 'income' : 'money';
    }

    public function save(TimeChainService $chain): void
    {
        $user = Auth::user();
        $tz = $user->tz();

        if ($this->type === 'time') {
            $rules = [
                'loggedAt' => ['required', 'date'],
                'note' => ['nullable', 'string', 'max:255'],
            ];
            if ($this->useManualDuration) {
                $rules['durationMinutes'] = ['required', 'integer', 'min:0', 'max:1440'];
            }
            $this->validate($rules);
        } else {
            $this->validate([
                'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
                'loggedAt' => ['required', 'date'],
                'note' => ['nullable', 'string', 'max:255'],
            ]);
        }

        $tagType = $this->activeTagType();
        $tagId = $this->selectedTagId;
        $typedName = trim($this->newTagName);

        if ($typedName !== '') {
            $existing = Tag::query()
                ->where('user_id', $user->id)
                ->where('type', $tagType)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($typedName)])
                ->first();

            if ($existing) {
                if ($existing->is_archived) {
                    $existing->update(['is_archived' => false]);
                }
                $tagId = $existing->id;
            } else {
                $created = Tag::create([
                    'user_id' => $user->id,
                    'name' => mb_substr($typedName, 0, 60),
                    'type' => $tagType,
                ]);
                $tagId = $created->id;
            }
        }

        if (! $tagId) {
            $this->addError('tag', 'Pick a tag or type a new one.');

            return;
        }

        $loggedAtUtc = Carbon::parse($this->loggedAt, $tz)->utc();
        $cleanNote = trim($this->note) !== '' ? trim($this->note) : null;

        if ($this->type === 'time') {
            $chain->saveTimeLog(
                user: $user,
                tagId: $tagId,
                loggedAtUtc: $loggedAtUtc,
                isManual: $this->useManualDuration,
                manualMinutes: $this->useManualDuration ? (int) $this->durationMinutes : null,
                note: $cleanNote,
                editingLogId: $this->editingLogId,
            );
        } else {
            $payload = [
                'user_id' => $user->id,
                'tag_id' => $tagId,
                'type' => 'money',
                'duration_minutes' => null,
                'is_manual_duration' => false,
                'amount' => (float) $this->amount,
                'money_direction' => $this->moneyDirection,
                'note' => $cleanNote,
                'logged_at' => $loggedAtUtc,
                'started_at' => null,
            ];

            if ($this->editingLogId) {
                LogEntry::query()
                    ->where('user_id', $user->id)
                    ->where('id', $this->editingLogId)
                    ->update($payload);
            } else {
                LogEntry::create($payload);
            }
        }

        $toast = $this->editingLogId ? 'Updated.' : 'Logged.';
        $this->open = false;
        $this->dispatch('log-saved');
        $this->dispatch('toast', message: $toast);
    }

    public function delete(TimeChainService $chain): void
    {
        if (! $this->editingLogId) {
            return;
        }

        $user = Auth::user();
        $log = LogEntry::query()
            ->where('user_id', $user->id)
            ->find($this->editingLogId);

        if ($log) {
            if ($log->type === 'time') {
                $chain->deleteTimeLog($user, $log);
            } else {
                $log->delete();
            }
        }

        $this->open = false;
        $this->dispatch('log-saved');
        $this->dispatch('toast', message: 'Removed.');
    }

    public function render(TimeChainService $chain)
    {
        $user = Auth::user();
        $tagType = $this->activeTagType();

        $tags = $user
            ? Tag::query()
                ->where('user_id', $user->id)
                ->where('type', $tagType)
                ->where('is_archived', false)
                ->orderBy('name')
                ->get()
            : collect();

        $autoPreview = null;
        if ($user && $this->open && $this->type === 'time' && $this->loggedAt !== '') {
            try {
                $endUtc = Carbon::parse($this->loggedAt, $user->tz())->utc();
                $span = $chain->previewAutoSpan($user, $endUtc, $this->editingLogId);
                $autoPreview = [
                    'previous_name' => $span['previous']?->tag?->name,
                    'started_local' => $span['started_at'] ? $user->toLocal($span['started_at']) : null,
                    'ended_local' => $user->toLocal($endUtc),
                    'duration_minutes' => $span['duration_minutes'],
                ];
            } catch (\Throwable) {
                $autoPreview = null;
            }
        }

        return view('livewire.quick-log-modal', [
            'tags' => $tags,
            'currencySymbol' => $user?->currency_symbol ?: '₹',
            'autoPreview' => $autoPreview,
        ]);
    }
}
