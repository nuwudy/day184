<div class="space-y-6">
    {{-- Subtle Day Switcher --}}
    <div class="flex items-center justify-between">
        <button type="button"
                wire:click="previousDay"
                class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-xs font-medium text-neutral-500 transition hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-900 dark:hover:text-neutral-100">
            <span>&lsaquo;</span>
            <span>{{ $isToday ? 'Yesterday' : $date->copy()->subDay()->format('M j') }}</span>
        </button>

        <div class="text-center">
            <p class="text-sm font-medium text-neutral-900 dark:text-neutral-100">
                @if($isToday)
                    Today
                @elseif($isYesterday)
                    Yesterday
                @else
                    {{ $date->format('D, M j') }}
                @endif
            </p>
            <p class="text-[11px] text-neutral-400">
                {{ $date->format('M j, Y') }}
                @if($selectedDayNumber >= 1 && $selectedDayNumber <= 184)
                    · Day {{ $selectedDayNumber }}
                @endif
            </p>
        </div>

        <button type="button"
                wire:click="nextDay"
                @disabled($isToday)
                class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-xs font-medium transition {{ $isToday ? 'cursor-default text-neutral-300 dark:text-neutral-700' : 'text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-900 dark:hover:text-neutral-100' }}">
            <span>{{ $isYesterday ? 'Today' : ($isToday ? 'Today' : $date->copy()->addDay()->format('M j')) }}</span>
            <span>&rsaquo;</span>
        </button>
    </div>

    {{-- Phase 3-5: Compact Habit Check-in Strip --}}
    @if($phase >= 3 && $habits->isNotEmpty())
        <section class="rounded-2xl border border-neutral-200/80 bg-neutral-50/70 p-4 dark:border-neutral-800 dark:bg-neutral-900/50">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-xs font-medium uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                    Habits
                </h2>
                <a href="{{ route('grow') }}" class="text-xs text-neutral-400 hover:text-neutral-700 dark:hover:text-neutral-200">
                    Manage
                </a>
            </div>

            <div class="space-y-3">
                @foreach($habits as $habit)
                    @php $status = $checkinsByHabit[$habit->id] ?? null; @endphp
                    <div class="flex flex-col gap-2 rounded-xl bg-white p-3 dark:bg-[#141414] sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-medium text-neutral-900 dark:text-neutral-100">{{ $habit->name }}</span>
                                <span class="rounded-full bg-neutral-100 px-2 py-0.5 text-[10px] capitalize text-neutral-500 dark:bg-neutral-800 dark:text-neutral-400">
                                    {{ $habit->category }}
                                </span>
                            </div>
                            <p class="mt-0.5 truncate text-[11px] text-neutral-400">
                                Normal: {{ $habit->normal_target }} · Floor: {{ $habit->floor_target }}
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-1">
                            @foreach(['normal' => 'Done', 'floor' => 'Floor', 'rest' => 'Rest'] as $key => $label)
                                <button type="button"
                                        wire:click="setHabitStatus({{ $habit->id }}, '{{ $key }}')"
                                        class="rounded-lg border px-2.5 py-1 text-xs font-medium transition {{ $status === $key ? 'border-neutral-900 bg-neutral-900 text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900' : 'border-neutral-200 text-neutral-600 hover:border-neutral-400 dark:border-neutral-800 dark:text-neutral-400' }}">
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Phase 5: Daily Autonomy Prompt --}}
    @if($phase >= 5)
        <section class="rounded-2xl border border-neutral-200/80 p-4 dark:border-neutral-800">
            <p class="text-sm font-medium text-neutral-900 dark:text-neutral-100">
                Did I live like the person I'm becoming today?
            </p>
            <div class="mt-3 flex items-center gap-2">
                @foreach(['yes' => 'Yes', 'mostly' => 'Mostly', 'no' => 'Not today'] as $val => $label)
                    <button type="button"
                            wire:click="saveAutonomy('{{ $val }}')"
                            class="flex-1 rounded-xl border py-2 text-xs font-medium transition {{ $autonomyCheck?->answer === $val ? 'border-neutral-900 bg-neutral-900 text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900' : 'border-neutral-200 text-neutral-600 hover:border-neutral-400 dark:border-neutral-800 dark:text-neutral-400' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
            <input type="text"
                   wire:model.blur="autonomyNote"
                   wire:keydown.enter="saveAutonomy('{{ $autonomyCheck?->answer ?? 'yes' }}')"
                   placeholder="Optional honest 1-line reflection..."
                   class="mt-2.5 w-full rounded-xl border border-neutral-200 bg-transparent px-3 py-2 text-xs outline-none focus:border-neutral-900 dark:border-neutral-800 dark:focus:border-neutral-100">
        </section>
    @endif

    {{-- Quiet Daily Totals --}}
    @if($logs->isNotEmpty())
        <div class="flex items-center justify-between border-y border-neutral-100 py-3 text-xs text-neutral-500 dark:border-neutral-800/80 dark:text-neutral-400">
            <span>{{ $logs->count() }} {{ Str::plural('entry', $logs->count()) }}</span>
            <div class="flex items-center gap-4 font-medium text-neutral-800 dark:text-neutral-200">
                @if($totalMinutes > 0)
                    <span>{{ \App\Models\User::formatDuration($totalMinutes) }}</span>
                @endif
                @if($totalMoney > 0)
                    <span>{{ $user->formatMoney($totalMoney) }}</span>
                @endif
            </div>
        </div>
    @endif

    {{-- Chronological Timestamped Feed --}}
    @if($logs->isEmpty())
        <div class="py-16 text-center">
            <p class="text-sm text-neutral-500 dark:text-neutral-400">
                Nothing logged for this day yet.
            </p>
            <p class="mt-1 text-xs text-neutral-400 dark:text-neutral-500">
                Tap <span class="font-medium text-neutral-700 dark:text-neutral-300">+</span> whenever you notice time or money moving.
            </p>
            <button type="button"
                    x-on:click="$dispatch('open-quick-log', { date: '{{ $selectedDate }}' })"
                    class="mt-5 inline-flex items-center gap-1.5 rounded-full border border-neutral-200 px-4 py-2 text-xs font-medium text-neutral-800 transition hover:border-neutral-900 dark:border-neutral-800 dark:text-neutral-200 dark:hover:border-neutral-100">
                <span>+ Log entry</span>
            </button>
        </div>
    @else
        <div class="divide-y divide-neutral-100 dark:divide-neutral-800/80">
            @foreach($logs as $entry)
                <button type="button"
                        wire:key="log-{{ $entry->id }}"
                        x-on:click="$dispatch('edit-log', { logId: {{ $entry->id }} })"
                        class="flex w-full items-start justify-between gap-3 py-3.5 text-left transition hover:bg-neutral-50/80 dark:hover:bg-neutral-900/50 -mx-2 px-2 rounded-xl">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="text-xs tabular-nums text-neutral-400">
                                {{ $entry->logged_at->format('g:i A') }}
                            </span>
                            <span class="text-neutral-300 dark:text-neutral-700">&middot;</span>
                            <span class="truncate text-sm font-medium text-neutral-900 dark:text-neutral-100">
                                {{ $entry->tag?->name ?? 'Untagged' }}
                            </span>
                        </div>
                        @if($entry->note)
                            <p class="mt-0.5 truncate text-xs text-neutral-500 dark:text-neutral-400">
                                {{ $entry->note }}
                            </p>
                        @endif
                    </div>

                    <div class="shrink-0 text-right">
                        <span class="text-sm font-medium tabular-nums text-neutral-900 dark:text-neutral-100">
                            @if($entry->type === 'time')
                                {{ \App\Models\User::formatDuration((int) $entry->duration_minutes) }}
                            @else
                                {{ $user->formatMoney($entry->amount) }}
                            @endif
                        </span>
                    </div>
                </button>
            @endforeach
        </div>
    @endif

    @if(! $isToday)
        <div class="pt-2 text-center">
            <button type="button"
                    x-on:click="$dispatch('open-quick-log', { date: '{{ $selectedDate }}' })"
                    class="rounded-full border border-neutral-200 px-4 py-1.5 text-xs font-medium text-neutral-600 transition hover:border-neutral-900 hover:text-neutral-900 dark:border-neutral-800 dark:text-neutral-400 dark:hover:border-neutral-100 dark:hover:text-neutral-100">
                + Add missed entry for {{ $date->format('M j') }}
            </button>
        </div>
    @endif
</div>
