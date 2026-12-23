<?php

namespace App\Livewire;

use App\Models\LogEntry;
use App\Models\Tag;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class QuickLogModal extends Component
{
    public bool $open = false;

    public ?int $editingLogId = null;

    public string $type = 'time'; // time | money

    public ?int $selectedTagId = null;

    public string $newTagName = '';

    public ?int $durationMinutes = 30;

    public string $amount = '';

    public string $note = '';

    public string $loggedAt = '';

    #[On('open-quick-log')]
    public function openModal(?string $date = null, string $type = 'time'): void
    {
        $user = Auth::user();
        $this->resetValidation();
        $this->editingLogId = null;
        $this->type = in_array($type, ['time', 'money'], true) ? $type : 'time';
        $this->selectedTagId = null;
        $this->newTagName = '';
        $this->durationMinutes = 30;
        $this->amount = '';
        $this->note = '';

        $baseDate = $date
            ? Carbon::parse($date)->setTimeFrom(now())
            : $user->effectiveDate()->setTimeFrom(now());

        $this->loggedAt = $baseDate->format('Y-m-d\TH:i');
        $this->open = true;
    }

    #[On('edit-log')]
    public function openEdit(int $logId): void
    {
        $log = LogEntry::query()
            ->where('user_id', Auth::id())
            ->find($logId);

        if (! $log) {
            return;
        }

        $this->resetValidation();
        $this->editingLogId = $log->id;
        $this->type = $log->type;
        $this->selectedTagId = $log->tag_id;
        $this->newTagName = '';
        $this->durationMinutes = $log->duration_minutes;
        $this->amount = $log->amount !== null ? rtrim(rtrim((string) $log->amount, '0'), '.') : '';
        $this->note = $log->note ?? '';
        $this->loggedAt = $log->logged_at->format('Y-m-d\TH:i');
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

    public function selectTag(int $tagId): void
    {
        $this->selectedTagId = $tagId;
        $this->newTagName = '';
    }

    public function setDuration(int $minutes): void
    {
        $this->durationMinutes = $minutes;
    }

    public function close(): void
    {
        $this->open = false;
    }

    public function save(): void
    {
        $user = Auth::user();

        if ($this->type === 'time') {
            $this->validate([
                'durationMinutes' => ['required', 'integer', 'min:1', 'max:1440'],
                'loggedAt' => ['required', 'date'],
                'note' => ['nullable', 'string', 'max:255'],
            ]);
        } else {
            $this->validate([
                'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
                'loggedAt' => ['required', 'date'],
                'note' => ['nullable', 'string', 'max:255'],
            ]);
        }

        $tagId = $this->selectedTagId;
        $typedName = trim($this->newTagName);

        if ($typedName !== '') {
            $existing = Tag::query()
                ->where('user_id', $user->id)
                ->where('type', $this->type)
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
                    'type' => $this->type,
                ]);
                $tagId = $created->id;
            }
        }

        if (! $tagId) {
            $this->addError('tag', 'Pick a tag or type a new one.');

            return;
        }

        $payload = [
            'user_id' => $user->id,
            'tag_id' => $tagId,
            'type' => $this->type,
            'duration_minutes' => $this->type === 'time' ? (int) $this->durationMinutes : null,
            'amount' => $this->type === 'money' ? (float) $this->amount : null,
            'note' => trim($this->note) !== '' ? trim($this->note) : null,
            'logged_at' => Carbon::parse($this->loggedAt),
        ];

        if ($this->editingLogId) {
            LogEntry::query()
                ->where('user_id', $user->id)
                ->where('id', $this->editingLogId)
                ->update($payload);
            $toast = 'Updated.';
        } else {
            LogEntry::create($payload);
            $toast = 'Logged.';
        }

        $this->open = false;
        $this->dispatch('log-saved');
        $this->dispatch('toast', message: $toast);
    }

    public function delete(): void
    {
        if (! $this->editingLogId) {
            return;
        }

        LogEntry::query()
            ->where('user_id', Auth::id())
            ->where('id', $this->editingLogId)
            ->delete();

        $this->open = false;
        $this->dispatch('log-saved');
        $this->dispatch('toast', message: 'Removed.');
    }

    public function render()
    {
        $user = Auth::user();
        $tags = $user
            ? Tag::query()
                ->where('user_id', $user->id)
                ->where('type', $this->type)
                ->where('is_archived', false)
                ->orderBy('name')
                ->get()
            : collect();

        return view('livewire.quick-log-modal', [
            'tags' => $tags,
            'currencySymbol' => $user?->currency_symbol ?: '₹',
        ]);
    }
}
