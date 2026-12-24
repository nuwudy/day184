<div class="space-y-5">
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

    {{-- Scrollable Summary Strips: Time & Money (Spent / Earned) --}}
    @if($totalMinutes > 0 || $totalSpent > 0 || $totalEarned > 0)
        <section class="space-y-2">
            {{-- Time Strip --}}
            @if($totalMinutes > 0)
                <div class="no-scrollbar -mx-4 flex items-center gap-2 overflow-x-auto px-4 py-0.5">
                    <span class="shrink-0 rounded-full bg-neutral-900 px-3 py-1.5 text-xs font-medium tabular-nums text-white dark:bg-neutral-100 dark:text-neutral-900">
                        Time · {{ \App\Models\User::formatDuration($totalMinutes) }}
                    </span>
                    @foreach($timeStrip as $chip)
                        <span class="shrink-0 rounded-full border border-neutral-200 bg-neutral-50 px-3 py-1.5 text-xs tabular-nums text-neutral-700 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300">
                            <span class="font-medium text-neutral-900 dark:text-neutral-100">{{ $chip['name'] }}</span>
                            <span class="ml-1 text-neutral-500 dark:text-neutral-400">{{ \App\Models\User::formatDuration($chip['minutes']) }}</span>
                        </span>
                    @endforeach
                </div>
            @endif

            {{-- Money Strip (Spent + Earned + Net + Per Tag) --}}
            @if($totalSpent > 0 || $totalEarned > 0)
                <div class="no-scrollbar -mx-4 flex items-center gap-2 overflow-x-auto px-4 py-0.5">
                    @if($totalSpent > 0)
                        <span class="shrink-0 rounded-full bg-amber-950/90 px-3 py-1.5 text-xs font-medium tabular-nums text-amber-50 dark:bg-amber-900/60 dark:text-amber-100">
                            Spent &minus;{{ $user->formatMoney($totalSpent) }}
                        </span>
                    @endif
                    @if($totalEarned > 0)
                        <span class="shrink-0 rounded-full bg-emerald-900 px-3 py-1.5 text-xs font-medium tabular-nums text-emerald-50 dark:bg-emerald-900/70 dark:text-emerald-100">
                            Earned +{{ $user->formatMoney($totalEarned) }}
                        </span>
                    @endif
                    @if($totalSpent > 0 && $totalEarned > 0)
                        <span class="shrink-0 rounded-full border border-neutral-200 bg-white px-3 py-1.5 text-xs font-medium tabular-nums text-neutral-700 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-200">
                            Net {{ $netMoney >= 0 ? '+' : '−' }}{{ $user->formatMoney(abs($netMoney)) }}
                        </span>
                    @endif
                    @foreach($moneyStrip as $chip)
                        <span class="shrink-0 rounded-full border px-3 py-1.5 text-xs tabular-nums {{ $chip['direction'] === 'earned' ? 'border-emerald-200/80 bg-emerald-50/70 text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-200' : 'border-neutral-200 bg-neutral-50 text-neutral-700 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300' }}">
                            <span class="font-medium">{{ $chip['name'] }}</span>
                            <span class="ml-1 opacity-80">{{ $chip['direction'] === 'earned' ? '+' : '−' }}{{ $user->formatMoney($chip['amount']) }}</span>
                        </span>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    {{-- Chronological Chain Feed with Alternating Subtle Color Distinction --}}
    @if($logs->isEmpty())
        <div class="py-16 text-center">
            <p class="text-sm text-neutral-500 dark:text-neutral-400">
                Nothing logged for this day yet.
            </p>
            <p class="mt-1 text-xs text-neutral-400 dark:text-neutral-500">
                Tap <span class="font-medium text-neutral-700 dark:text-neutral-300">+</span> when you wake up or finish an activity — duration auto-calculates from your previous entry.
            </p>
            <button type="button"
                    x-on:click="$dispatch('open-quick-log', { date: '{{ $selectedDate }}' })"
                    class="mt-5 inline-flex items-center gap-1.5 rounded-full border border-neutral-200 px-4 py-2 text-xs font-medium text-neutral-800 transition hover:border-neutral-900 dark:border-neutral-800 dark:text-neutral-200 dark:hover:border-neutral-100">
                <span>+ Log entry</span>
            </button>
        </div>
    @else
        <div class="space-y-1.5">
            @foreach($logs as $entry)
                @php
                    $isEarned = $entry->type === 'money' && $entry->money_direction === 'earned';
                    $isSpent = $entry->type === 'money' && ! $isEarned;
                    $isAlt = $loop->index % 2 === 1;

                    if ($isEarned) {
                        $rowClasses = 'border-l-emerald-500 bg-emerald-50/50 hover:bg-emerald-50 dark:border-l-emerald-500 dark:bg-emerald-950/25 dark:hover:bg-emerald-950/40';
                    } elseif ($isSpent) {
                        $rowClasses = 'border-l-amber-500/80 bg-amber-50/45 hover:bg-amber-50/80 dark:border-l-amber-500/70 dark:bg-amber-950/20 dark:hover:bg-amber-950/35';
                    } elseif ($isAlt) {
                        $rowClasses = 'border-l-slate-400 bg-slate-50/80 hover:bg-slate-100/80 dark:border-l-slate-500 dark:bg-[#17191d] dark:hover:bg-[#1e2127]';
                    } else {
                        $rowClasses = 'border-l-neutral-800 bg-white hover:bg-neutral-50 dark:border-l-neutral-300 dark:bg-[#111111] dark:hover:bg-[#181818]';
                    }

                    $endLocal = $user->toLocal($entry->logged_at);
                    $startLocal = $entry->started_at ? $user->toLocal($entry->started_at) : null;
                @endphp

                <button type="button"
                        wire:key="log-{{ $entry->id }}"
                        x-on:click="$dispatch('edit-log', { logId: {{ $entry->id }} })"
                        class="flex w-full items-start justify-between gap-3 rounded-xl border border-neutral-200/60 border-l-[3px] px-3.5 py-3 text-left transition dark:border-neutral-800/70 {{ $rowClasses }}">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                            <span class="text-xs tabular-nums text-neutral-500 dark:text-neutral-400">
                                @if($entry->type === 'time' && $startLocal && (int) $entry->duration_minutes > 0)
                                    {{ $startLocal->format('g:i A') }} &ndash; {{ $endLocal->format('g:i A') }}
                                @else
                                    {{ $endLocal->format('g:i A') }}
                                @endif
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
                        @if($entry->type === 'time')
                            @if((int) $entry->duration_minutes > 0)
                                <span class="text-sm font-semibold tabular-nums text-neutral-900 dark:text-neutral-100">
                                    {{ \App\Models\User::formatDuration((int) $entry->duration_minutes) }}
                                </span>
                            @else
                                <span class="rounded-full bg-neutral-100 px-2 py-0.5 text-[10px] font-medium text-neutral-500 dark:bg-neutral-800 dark:text-neutral-400">
                                    start
                                </span>
                            @endif
                        @elseif($isEarned)
                            <span class="text-sm font-semibold tabular-nums text-emerald-700 dark:text-emerald-400">
                                +{{ $user->formatMoney($entry->amount) }}
                            </span>
                        @else
                            <span class="text-sm font-semibold tabular-nums text-neutral-900 dark:text-neutral-100">
                                &minus;{{ $user->formatMoney($entry->amount) }}
                            </span>
                        @endif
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
