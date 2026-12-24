<div class="space-y-8">
    {{-- 184-Dot Grid --}}
    <section class="rounded-2xl border border-neutral-200/80 p-4 dark:border-neutral-800">
        <div class="mb-3 flex items-baseline justify-between">
            <div>
                <h1 class="text-sm font-semibold tracking-tight text-neutral-900 dark:text-neutral-100">
                    184 Days
                </h1>
                <p class="text-xs text-neutral-500 dark:text-neutral-400">
                    Each row is one 14-day cycle.
                </p>
            </div>
            <span class="text-xs tabular-nums text-neutral-400">
                {{ $currentDay }} / 184
            </span>
        </div>

        <div class="grid grid-cols-14 gap-1.5 sm:gap-2">
            @foreach($dots as $dot)
                <div title="Day {{ $dot['day'] }} ({{ $dot['date'] }})"
                     class="flex items-center justify-center">
                    @if($dot['state'] === 'solid')
                        <span class="h-3.5 w-3.5 rounded-full bg-neutral-900 dark:bg-neutral-100 {{ $dot['is_today'] ? 'ring-2 ring-neutral-400 ring-offset-2 dark:ring-neutral-500 dark:ring-offset-[#0f0f0f]' : '' }}"></span>
                    @elseif($dot['state'] === 'half')
                        <span class="relative h-3.5 w-3.5 overflow-hidden rounded-full border border-neutral-900 dark:border-neutral-100 {{ $dot['is_today'] ? 'ring-2 ring-neutral-400 ring-offset-2 dark:ring-neutral-500 dark:ring-offset-[#0f0f0f]' : '' }}">
                            <span class="absolute inset-y-0 left-0 w-1/2 bg-neutral-900 dark:bg-neutral-100"></span>
                        </span>
                    @elseif($dot['state'] === 'hollow')
                        <span class="h-3.5 w-3.5 rounded-full border border-neutral-400 dark:border-neutral-600 {{ $dot['is_today'] ? 'ring-2 ring-neutral-400 ring-offset-2 dark:ring-neutral-500 dark:ring-offset-[#0f0f0f]' : '' }}"></span>
                    @else
                        <span class="h-2.5 w-2.5 rounded-full bg-neutral-100 dark:bg-neutral-800/80"></span>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-4 border-t border-neutral-100 pt-3 text-[11px] text-neutral-500 dark:border-neutral-800/80 dark:text-neutral-400">
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-neutral-900 dark:bg-neutral-100"></span>
                Honest / Normal
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="relative h-2.5 w-2.5 overflow-hidden rounded-full border border-neutral-900 dark:border-neutral-100">
                    <span class="absolute inset-y-0 left-0 w-1/2 bg-neutral-900 dark:bg-neutral-100"></span>
                </span>
                Rough day (Floor)
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full border border-neutral-400 dark:border-neutral-600"></span>
                Rest / Unlogged
            </span>
        </div>
    </section>

    {{-- Phase 5 (Day 184): Proof Report --}}
    @if($proofStats && $first14 && $last14)
        <section class="rounded-2xl border border-neutral-900 bg-neutral-50/70 p-5 dark:border-neutral-200 dark:bg-neutral-900/60">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-medium uppercase tracking-wider text-neutral-500">Day 184 · Proof Report</p>
                    <h2 class="mt-1 text-lg font-semibold tracking-tight text-neutral-900 dark:text-neutral-100">
                        {{ $user->name ? $user->name.'\'s 184-Day Proof' : 'Your 184-Day Proof' }}
                    </h2>
                    <p class="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400">
                        {{ $user->cycleStartDate()->format('M j, Y') }} — {{ $user->dateForDay(184)->format('M j, Y') }}
                    </p>
                </div>
                <button type="button"
                        onclick="window.print()"
                        class="no-print rounded-full border border-neutral-300 px-3.5 py-1.5 text-xs font-medium text-neutral-800 transition hover:border-neutral-900 dark:border-neutral-700 dark:text-neutral-200 dark:hover:border-neutral-100">
                    Print / PDF
                </button>
            </div>

            <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                <div class="rounded-xl bg-white p-3 dark:bg-[#141414]">
                    <p class="text-lg font-semibold tabular-nums">{{ $proofStats['solid_days'] }}</p>
                    <p class="text-[11px] text-neutral-500">Solid days</p>
                </div>
                <div class="rounded-xl bg-white p-3 dark:bg-[#141414]">
                    <p class="text-lg font-semibold tabular-nums">{{ $proofStats['half_days'] }}</p>
                    <p class="text-[11px] text-neutral-500">Floor days</p>
                </div>
                <div class="rounded-xl bg-white p-3 dark:bg-[#141414]">
                    <p class="text-lg font-semibold tabular-nums">{{ $proofStats['total_logs'] }}</p>
                    <p class="text-[11px] text-neutral-500">Honest logs</p>
                </div>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-3 text-xs">
                <div class="rounded-xl bg-white p-3.5 dark:bg-[#141414]">
                    <p class="font-medium text-neutral-400">Days 1–14 (Start)</p>
                    <p class="mt-2 font-semibold text-neutral-900 dark:text-neutral-100">
                        Unnecessary time: {{ \App\Models\User::formatDuration($first14['unnecessary_minutes']) }}
                    </p>
                    <p class="mt-1 font-semibold text-neutral-900 dark:text-neutral-100">
                        Unnecessary money: {{ $user->formatMoney($first14['unnecessary_money']) }}
                    </p>
                </div>
                <div class="rounded-xl bg-white p-3.5 dark:bg-[#141414]">
                    <p class="font-medium text-neutral-400">Days 171–184 (End)</p>
                    <p class="mt-2 font-semibold text-neutral-900 dark:text-neutral-100">
                        Unnecessary time: {{ \App\Models\User::formatDuration($last14['unnecessary_minutes']) }}
                    </p>
                    <p class="mt-1 font-semibold text-neutral-900 dark:text-neutral-100">
                        Unnecessary money: {{ $user->formatMoney($last14['unnecessary_money']) }}
                    </p>
                </div>
            </div>

            @if($proofStats['autonomy_total'] > 0)
                <p class="mt-4 text-xs text-neutral-600 dark:text-neutral-400">
                    Phase 5 autonomy prompt: lived like the person you're becoming on
                    <span class="font-semibold text-neutral-900 dark:text-neutral-100">{{ $proofStats['autonomy_yes'] }} of {{ $proofStats['autonomy_total'] }}</span> recorded days.
                </p>
            @endif
        </section>
    @endif

    {{-- Phase 2 (Days 15-21): The 14-Day Truth Report & Audit --}}
    @if($phase === 2 && $first14)
        <section class="rounded-2xl border border-neutral-200/80 bg-neutral-50/70 p-5 dark:border-neutral-800 dark:bg-neutral-900/50">
            <p class="text-[11px] font-medium uppercase tracking-wider text-neutral-500">Phase 2 · 14-Day Truth Report</p>
            <h2 class="mt-1 text-base font-semibold tracking-tight text-neutral-900 dark:text-neutral-100">
                What Days 1–14 actually looked like
            </h2>
            <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">
                Mark each tag as Essential or Unnecessary. Don't add habits yet — just see the leaks clearly.
            </p>

            {{-- Top 3 Drains & Top 3 Leaks --}}
            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="rounded-xl bg-white p-3.5 dark:bg-[#141414]">
                    <p class="text-[11px] font-medium uppercase tracking-wider text-neutral-400">Top 3 Time Drains</p>
                    @forelse($first14['time']->take(3) as $item)
                        <div class="mt-2 flex items-center justify-between text-xs">
                            <span class="truncate text-neutral-800 dark:text-neutral-200">{{ $item['name'] }}</span>
                            <span class="font-medium tabular-nums">{{ \App\Models\User::formatDuration($item['value']) }}</span>
                        </div>
                    @empty
                        <p class="mt-2 text-xs text-neutral-400">No time logs in Days 1–14.</p>
                    @endforelse
                </div>

                <div class="rounded-xl bg-white p-3.5 dark:bg-[#141414]">
                    <p class="text-[11px] font-medium uppercase tracking-wider text-neutral-400">Top 3 Money Leaks</p>
                    @forelse($first14['money']->take(3) as $item)
                        <div class="mt-2 flex items-center justify-between text-xs">
                            <span class="truncate text-neutral-800 dark:text-neutral-200">{{ $item['name'] }}</span>
                            <span class="font-medium tabular-nums">{{ $user->formatMoney($item['value']) }}</span>
                        </div>
                    @empty
                        <p class="mt-2 text-xs text-neutral-400">No money logs in Days 1–14.</p>
                    @endforelse
                </div>
            </div>

            {{-- Unnecessary Totals --}}
            <div class="mt-4 flex items-center justify-between rounded-xl border border-neutral-200 bg-white px-4 py-3 text-xs dark:border-neutral-800 dark:bg-[#141414]">
                <span class="text-neutral-500 dark:text-neutral-400">Going to Unnecessary tags (Days 1–14)</span>
                <span class="font-semibold tabular-nums text-neutral-900 dark:text-neutral-100">
                    {{ \App\Models\User::formatDuration($first14['unnecessary_minutes']) }} · {{ $user->formatMoney($first14['unnecessary_money']) }}
                </span>
            </div>

            {{-- Tag Audit List --}}
            @if($allTags->isNotEmpty())
                <div class="mt-4 space-y-2">
                    @foreach($allTags as $tag)
                        <div class="flex items-center justify-between gap-2 rounded-xl bg-white px-3.5 py-2.5 dark:bg-[#141414]">
                            <div class="min-w-0">
                                <span class="text-xs font-medium text-neutral-900 dark:text-neutral-100">{{ $tag->name }}</span>
                                <span class="ml-1.5 text-[10px] uppercase text-neutral-400">{{ $tag->type }}</span>
                            </div>
                            <div class="flex shrink-0 gap-1">
                                <button type="button"
                                        wire:click="setAuditStatus({{ $tag->id }}, 'essential')"
                                        class="rounded-lg border px-2.5 py-1 text-[11px] font-medium transition {{ $tag->audit_status === 'essential' ? 'border-neutral-900 bg-neutral-900 text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900' : 'border-neutral-200 text-neutral-500 hover:border-neutral-400 dark:border-neutral-800 dark:text-neutral-400' }}">
                                    Essential
                                </button>
                                <button type="button"
                                        wire:click="setAuditStatus({{ $tag->id }}, 'unnecessary')"
                                        class="rounded-lg border px-2.5 py-1 text-[11px] font-medium transition {{ $tag->audit_status === 'unnecessary' ? 'border-neutral-900 bg-neutral-900 text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900' : 'border-neutral-200 text-neutral-500 hover:border-neutral-400 dark:border-neutral-800 dark:text-neutral-400' }}">
                                    Unnecessary
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    {{-- Phase 4 & 5: Halfway Comparison (Days 1-14 vs Last 14 Days) --}}
    @if($phase >= 4 && $first14 && $last14)
        <section class="rounded-2xl border border-neutral-200/80 p-4 dark:border-neutral-800">
            <p class="text-[11px] font-medium uppercase tracking-wider text-neutral-400">Halfway Comparison</p>
            <h2 class="mt-0.5 text-sm font-semibold text-neutral-900 dark:text-neutral-100">
                Days 1–14 vs. Last 14 Days
            </h2>

            <div class="mt-3 grid grid-cols-2 gap-3 text-xs">
                <div class="rounded-xl bg-neutral-50 p-3.5 dark:bg-neutral-900/70">
                    <p class="font-medium text-neutral-500">Days 1–14</p>
                    <dl class="mt-2.5 space-y-1.5">
                        <div class="flex justify-between">
                            <dt class="text-neutral-400">Time</dt>
                            <dd class="font-medium tabular-nums">{{ \App\Models\User::formatDuration($first14['total_minutes']) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-neutral-400">Unnecessary</dt>
                            <dd class="font-medium tabular-nums">{{ \App\Models\User::formatDuration($first14['unnecessary_minutes']) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-neutral-400">Money</dt>
                            <dd class="font-medium tabular-nums">{{ $user->formatMoney($first14['total_money']) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-neutral-400">Unnecessary</dt>
                            <dd class="font-medium tabular-nums">{{ $user->formatMoney($first14['unnecessary_money']) }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-xl bg-neutral-50 p-3.5 dark:bg-neutral-900/70">
                    <p class="font-medium text-neutral-900 dark:text-neutral-100">Last 14 Days</p>
                    <dl class="mt-2.5 space-y-1.5">
                        <div class="flex justify-between">
                            <dt class="text-neutral-400">Time</dt>
                            <dd class="font-medium tabular-nums">{{ \App\Models\User::formatDuration($last14['total_minutes']) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-neutral-400">Unnecessary</dt>
                            <dd class="font-medium tabular-nums">{{ \App\Models\User::formatDuration($last14['unnecessary_minutes']) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-neutral-400">Money</dt>
                            <dd class="font-medium tabular-nums">{{ $user->formatMoney($last14['total_money']) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-neutral-400">Unnecessary</dt>
                            <dd class="font-medium tabular-nums">{{ $user->formatMoney($last14['unnecessary_money']) }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </section>
    @endif

    {{-- Time & Money Breakdown --}}
    <section class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-semibold tracking-tight text-neutral-900 dark:text-neutral-100">
                Breakdown
            </h2>
            <div class="no-print inline-flex rounded-full bg-neutral-100 p-0.5 text-[11px] dark:bg-neutral-900">
                @foreach(['last_7' => '7d', 'first_14' => 'First 14d', 'last_14' => 'Last 14d', 'all' => 'All'] as $key => $label)
                    <button type="button"
                            wire:click="setRange('{{ $key }}')"
                            class="rounded-full px-2.5 py-1 font-medium transition {{ $range === $key ? 'bg-white text-neutral-900 shadow-xs dark:bg-neutral-800 dark:text-white' : 'text-neutral-500 hover:text-neutral-900 dark:text-neutral-400' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Time Bars --}}
        <div class="rounded-2xl border border-neutral-200/80 p-4 dark:border-neutral-800">
            <div class="mb-3 flex items-baseline justify-between">
                <span class="text-xs font-medium uppercase tracking-wider text-neutral-400">Time</span>
                <span class="text-xs font-semibold tabular-nums text-neutral-900 dark:text-neutral-100">
                    {{ \App\Models\User::formatDuration($breakdown['total_minutes']) }}
                </span>
            </div>

            @if($breakdown['time']->isEmpty())
                <p class="py-4 text-center text-xs text-neutral-400">No time logged in this window.</p>
            @else
                @php $maxTime = max(1, (int) $breakdown['time']->max('value')); @endphp
                <div class="space-y-3">
                    @foreach($breakdown['time'] as $item)
                        @php $pct = round(($item['value'] / $maxTime) * 100); @endphp
                        <div>
                            <div class="mb-1 flex items-center justify-between text-xs">
                                <span class="flex items-center gap-1.5 font-medium text-neutral-800 dark:text-neutral-200">
                                    {{ $item['name'] }}
                                    @if($item['audit_status'] === 'unnecessary')
                                        <span class="rounded bg-neutral-100 px-1.5 py-0.5 text-[10px] font-normal text-neutral-500 dark:bg-neutral-800 dark:text-neutral-400">unnecessary</span>
                                    @endif
                                </span>
                                <span class="tabular-nums text-neutral-500 dark:text-neutral-400">
                                    {{ \App\Models\User::formatDuration($item['value']) }}
                                </span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-neutral-100 dark:bg-neutral-800">
                                <div class="h-full rounded-full bg-neutral-900 dark:bg-neutral-200" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Money Spent Bars --}}
        <div class="rounded-2xl border border-neutral-200/80 p-4 dark:border-neutral-800">
            <div class="mb-3 flex items-baseline justify-between">
                <span class="text-xs font-medium uppercase tracking-wider text-neutral-400">Money Spent</span>
                <span class="text-xs font-semibold tabular-nums text-neutral-900 dark:text-neutral-100">
                    {{ $user->formatMoney($breakdown['total_money']) }}
                </span>
            </div>

            @if($breakdown['money']->isEmpty())
                <p class="py-4 text-center text-xs text-neutral-400">No spending logged in this window.</p>
            @else
                @php $maxMoney = max(1, (float) $breakdown['money']->max('value')); @endphp
                <div class="space-y-3">
                    @foreach($breakdown['money'] as $item)
                        @php $pct = round(($item['value'] / $maxMoney) * 100); @endphp
                        <div>
                            <div class="mb-1 flex items-center justify-between text-xs">
                                <span class="flex items-center gap-1.5 font-medium text-neutral-800 dark:text-neutral-200">
                                    {{ $item['name'] }}
                                    @if($item['audit_status'] === 'unnecessary')
                                        <span class="rounded bg-neutral-100 px-1.5 py-0.5 text-[10px] font-normal text-neutral-500 dark:bg-neutral-800 dark:text-neutral-400">unnecessary</span>
                                    @endif
                                </span>
                                <span class="tabular-nums text-neutral-500 dark:text-neutral-400">
                                    {{ $user->formatMoney($item['value']) }}
                                </span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-neutral-100 dark:bg-neutral-800">
                                <div class="h-full rounded-full bg-neutral-900 dark:bg-neutral-200" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Money Earned Bars --}}
        @if($breakdown['total_earned'] > 0)
            <div class="rounded-2xl border border-emerald-200/70 bg-emerald-50/30 p-4 dark:border-emerald-900/50 dark:bg-emerald-950/15">
                <div class="mb-3 flex items-baseline justify-between">
                    <span class="text-xs font-medium uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Money Earned</span>
                    <span class="text-xs font-semibold tabular-nums text-emerald-800 dark:text-emerald-300">
                        +{{ $user->formatMoney($breakdown['total_earned']) }}
                    </span>
                </div>

                @php $maxIncome = max(1, (float) $breakdown['income']->max('value')); @endphp
                <div class="space-y-3">
                    @foreach($breakdown['income'] as $item)
                        @php $pct = round(($item['value'] / $maxIncome) * 100); @endphp
                        <div>
                            <div class="mb-1 flex items-center justify-between text-xs">
                                <span class="font-medium text-neutral-800 dark:text-neutral-200">{{ $item['name'] }}</span>
                                <span class="tabular-nums text-emerald-700 dark:text-emerald-400">
                                    +{{ $user->formatMoney($item['value']) }}
                                </span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-emerald-100 dark:bg-emerald-950">
                                <div class="h-full rounded-full bg-emerald-700 dark:bg-emerald-400" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    {{-- 14-Day Pulse Check --}}
    @if($pulseMilestone)
        <section class="rounded-2xl border border-neutral-200/80 p-4 dark:border-neutral-800">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-medium uppercase tracking-wider text-neutral-400">14-Day Pulse Check</p>
                    <h2 class="mt-0.5 text-sm font-semibold text-neutral-900 dark:text-neutral-100">
                        Day {{ $pulseMilestone }} Snapshot
                    </h2>
                </div>
                <span class="text-xs text-neutral-400">
                    {{ intdiv($pulseMilestone, 14) }} of 13
                </span>
            </div>

            <form wire:submit.prevent="savePulseCheck" class="mt-4 space-y-3">
                <div>
                    <label class="block text-xs text-neutral-600 dark:text-neutral-400">
                        What drained you most these two weeks?
                    </label>
                    <textarea wire:model="pulseDrainedMost"
                              rows="2"
                              placeholder="Optional, raw and honest..."
                              class="mt-1 w-full rounded-xl border border-neutral-200 bg-white px-3 py-2 text-xs outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100"></textarea>
                </div>

                <div>
                    <label class="block text-xs text-neutral-600 dark:text-neutral-400">
                        What felt good?
                    </label>
                    <textarea wire:model="pulseFeltGood"
                              rows="2"
                              placeholder="Optional..."
                              class="mt-1 w-full rounded-xl border border-neutral-200 bg-white px-3 py-2 text-xs outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100"></textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                            class="rounded-xl bg-neutral-900 px-4 py-2 text-xs font-medium text-white transition hover:bg-neutral-800 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-white">
                        Save snapshot
                    </button>
                </div>
            </form>

            {{-- Collapsible Pulse History --}}
            @if($pulseChecks->isNotEmpty())
                <div class="mt-4 border-t border-neutral-100 pt-3 dark:border-neutral-800">
                    <button type="button"
                            wire:click="$toggle('showPulseHistory')"
                            class="flex w-full items-center justify-between text-xs font-medium text-neutral-500 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-neutral-100">
                        <span>Pulse history ({{ $pulseChecks->count() }} / 13)</span>
                        <span>{{ $showPulseHistory ? 'Hide' : 'Show' }}</span>
                    </button>

                    @if($showPulseHistory)
                        <div class="mt-3 space-y-3">
                            @foreach($pulseChecks as $pulse)
                                <div class="rounded-xl bg-neutral-50 p-3 text-xs dark:bg-neutral-900/70">
                                    <p class="font-semibold text-neutral-900 dark:text-neutral-100">Day {{ $pulse->day_number }}</p>
                                    @if($pulse->drained_most)
                                        <p class="mt-1 text-neutral-600 dark:text-neutral-300">
                                            <span class="text-neutral-400">Drained:</span> {{ $pulse->drained_most }}
                                        </p>
                                    @endif
                                    @if($pulse->felt_good)
                                        <p class="mt-1 text-neutral-600 dark:text-neutral-300">
                                            <span class="text-neutral-400">Felt good:</span> {{ $pulse->felt_good }}
                                        </p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </section>
    @endif
</div>
