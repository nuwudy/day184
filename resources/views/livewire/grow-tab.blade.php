<div class="space-y-6">
    {{-- Phase 1 (Days 1-14): Locked Calm Empty State --}}
    @if($phase === 1)
        <div class="mx-auto max-w-sm py-16 text-center">
            <div class="mx-auto mb-5 flex h-12 w-12 items-center justify-center rounded-2xl border border-neutral-200 text-neutral-400 dark:border-neutral-800">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 20V9m0 0c0-3.5 3-5.5 6-5.5 0 3.5-2 6-6 5.5Zm0 3c0-3-2.5-5-5.5-5 0 3 2 5 5.5 5Z" />
                </svg>
            </div>
            <h1 class="text-base font-semibold tracking-tight text-neutral-900 dark:text-neutral-100">
                Grow unlocks after your 14-day mirror.
            </h1>
            <p class="mt-2 text-sm leading-relaxed text-neutral-500 dark:text-neutral-400">
                For now, just watch. Notice where your time and money go without trying to fix anything yet.
            </p>
            <p class="mt-6 text-xs text-neutral-400">
                Day {{ $currentDay }} of 14 · {{ max(1, 15 - $currentDay) }} {{ Str::plural('day', max(1, 15 - $currentDay)) }} until Audit Mode
            </p>
        </div>

    {{-- Phase 2 (Days 15-21): Audit Mode --}}
    @elseif($phase === 2)
        <section class="space-y-5">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-wider text-neutral-400">Phase 2 · Audit Mode (Days 15–21)</p>
                <h1 class="mt-1 text-lg font-semibold tracking-tight text-neutral-900 dark:text-neutral-100">
                    Trim before you add.
                </h1>
                <p class="mt-1.5 text-sm leading-relaxed text-neutral-500 dark:text-neutral-400">
                    Before building new habits on Day 22, focus only on noticing and gently trimming 1–2 leaks from your audit.
                </p>
            </div>

            @if($unnecessaryTags->isEmpty())
                <div class="rounded-2xl border border-neutral-200/80 p-5 text-center dark:border-neutral-800">
                    <p class="text-sm text-neutral-600 dark:text-neutral-300">
                        You haven't marked any tags as Unnecessary yet.
                    </p>
                    <a href="{{ route('mirror') }}"
                       class="mt-3 inline-block rounded-full bg-neutral-900 px-4 py-2 text-xs font-medium text-white transition hover:bg-neutral-800 dark:bg-neutral-100 dark:text-neutral-900">
                        Open 14-Day Audit in Mirror
                    </a>
                </div>
            @else
                <div class="rounded-2xl border border-neutral-200/80 p-4 dark:border-neutral-800">
                    <p class="mb-3 text-xs font-medium uppercase tracking-wider text-neutral-400">
                        Your Unnecessary Leaks
                    </p>
                    <div class="divide-y divide-neutral-100 dark:divide-neutral-800/80">
                        @foreach($unnecessaryTags as $tag)
                            <div class="flex items-center justify-between py-2.5">
                                <span class="text-sm font-medium text-neutral-900 dark:text-neutral-100">{{ $tag->name }}</span>
                                <span class="rounded-full bg-neutral-100 px-2.5 py-0.5 text-[10px] uppercase text-neutral-500 dark:bg-neutral-800 dark:text-neutral-400">
                                    {{ $tag->type }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <p class="text-center text-xs text-neutral-400">
                First Habits unlock on Day 22 ({{ max(1, 22 - $currentDay) }} {{ Str::plural('day', max(1, 22 - $currentDay)) }} away).
            </p>
        </section>

    {{-- Phase 3, 4, 5: Habits Unlocked --}}
    @else
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-wider text-neutral-400">
                    Phase {{ $phase }} · {{ $user->currentPhaseName() }}
                </p>
                <h1 class="mt-0.5 text-lg font-semibold tracking-tight text-neutral-900 dark:text-neutral-100">
                    Active Habits ({{ $activeHabits->count() }}/{{ $cap }})
                </h1>
                <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">
                    @if($phase === 3)
                        Capped at 2 habits (1 Mental, 1 Physical). Every habit has a Normal target and a Rough Day floor.
                    @elseif($phase === 4)
                        Expansion phase — cap raised to 4 active habits.
                    @else
                        Autonomy phase — habits are yours to keep quietly.
                    @endif
                </p>
            </div>

            @if($activeHabits->count() < $cap && ! $showForm)
                <button type="button"
                        wire:click="openCreate"
                        class="shrink-0 rounded-full bg-neutral-900 px-4 py-2 text-xs font-medium text-white transition hover:bg-neutral-800 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-white">
                    + New habit
                </button>
            @endif
        </div>

        {{-- Phase 5 Autonomy Prompt --}}
        @if($phase >= 5)
            <section class="rounded-2xl border border-neutral-200/80 bg-neutral-50/70 p-4 dark:border-neutral-800 dark:bg-neutral-900/50">
                <p class="text-[11px] font-medium uppercase tracking-wider text-neutral-400">Daily Autonomy Prompt</p>
                <p class="mt-1 text-sm font-medium text-neutral-900 dark:text-neutral-100">
                    Did I live like the person I'm becoming today?
                </p>
                <div class="mt-3 flex gap-2">
                    @foreach(['yes' => 'Yes', 'mostly' => 'Mostly', 'no' => 'Not today'] as $val => $label)
                        <button type="button"
                                wire:click="saveAutonomy('{{ $val }}')"
                                class="flex-1 rounded-xl border py-2 text-xs font-medium transition {{ $todayAutonomy?->answer === $val ? 'border-neutral-900 bg-neutral-900 text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900' : 'border-neutral-200 bg-white text-neutral-600 hover:border-neutral-400 dark:border-neutral-800 dark:bg-[#141414] dark:text-neutral-400' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
                <input type="text"
                       wire:model.blur="autonomyNote"
                       wire:keydown.enter="saveAutonomy('{{ $todayAutonomy?->answer ?? 'yes' }}')"
                       placeholder="Optional 1-line note..."
                       class="mt-2.5 w-full rounded-xl border border-neutral-200 bg-white px-3 py-2 text-xs outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-[#141414] dark:focus:border-neutral-100">
            </section>
        @endif

        {{-- Create / Edit Habit Form --}}
        @if($showForm)
            <form wire:submit.prevent="saveHabit" class="space-y-4 rounded-2xl border border-neutral-200 p-4 dark:border-neutral-800">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-neutral-900 dark:text-neutral-100">
                        {{ $editingHabitId ? 'Edit habit' : 'Add a habit' }}
                    </h2>
                    <button type="button" wire:click="cancelForm" class="text-xs text-neutral-400 hover:text-neutral-700 dark:hover:text-neutral-200">
                        Cancel
                    </button>
                </div>

                <div>
                    <label class="block text-xs font-medium text-neutral-600 dark:text-neutral-400">Habit name</label>
                    <input type="text"
                           wire:model="name"
                           placeholder="e.g., Morning Walk, Reading"
                           class="mt-1 w-full rounded-xl border border-neutral-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                    @error('name') <p class="mt-1 text-xs text-neutral-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-medium text-neutral-600 dark:text-neutral-400">Category</label>
                    <div class="mt-1.5 flex gap-2">
                        @foreach(['mental' => 'Mental', 'physical' => 'Physical'] as $key => $label)
                            <button type="button"
                                    wire:click="$set('category', '{{ $key }}')"
                                    class="flex-1 rounded-xl border py-2 text-xs font-medium transition {{ $category === $key ? 'border-neutral-900 bg-neutral-900 text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900' : 'border-neutral-200 text-neutral-600 dark:border-neutral-800 dark:text-neutral-400' }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                    @error('category') <p class="mt-1 text-xs text-neutral-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-medium text-neutral-600 dark:text-neutral-400">Normal day target</label>
                    <input type="text"
                           wire:model="normalTarget"
                           placeholder="e.g., Walk 30 mins"
                           class="mt-1 w-full rounded-xl border border-neutral-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                    @error('normalTarget') <p class="mt-1 text-xs text-neutral-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-medium text-neutral-600 dark:text-neutral-400">Rough day / Floor target</label>
                    <input type="text"
                           wire:model="floorTarget"
                           placeholder="e.g., Walk 5 mins outside"
                           class="mt-1 w-full rounded-xl border border-neutral-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                    @error('floorTarget') <p class="mt-1 text-xs text-neutral-500">{{ $message }}</p> @enderror
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                            class="rounded-xl bg-neutral-900 px-5 py-2.5 text-xs font-medium text-white transition hover:bg-neutral-800 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-white">
                        {{ $editingHabitId ? 'Save changes' : 'Create habit' }}
                    </button>
                </div>
            </form>
        @endif

        {{-- Active Habits List --}}
        @if($activeHabits->isEmpty() && ! $showForm)
            <div class="rounded-2xl border border-dashed border-neutral-200 py-12 text-center dark:border-neutral-800">
                <p class="text-sm text-neutral-600 dark:text-neutral-300">No active habits yet.</p>
                <p class="mt-1 text-xs text-neutral-400">Start small. Pick a Normal target and an honest Floor for rough days.</p>
                <button type="button"
                        wire:click="openCreate"
                        class="mt-4 rounded-full bg-neutral-900 px-4 py-2 text-xs font-medium text-white dark:bg-neutral-100 dark:text-neutral-900">
                    + Add your first habit
                </button>
            </div>
        @else
            <div class="space-y-3">
                @foreach($activeHabits as $habit)
                    <div class="rounded-2xl border border-neutral-200/80 p-4 dark:border-neutral-800">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm font-semibold text-neutral-900 dark:text-neutral-100">{{ $habit->name }}</h3>
                                    <span class="rounded-full bg-neutral-100 px-2 py-0.5 text-[10px] capitalize text-neutral-500 dark:bg-neutral-800 dark:text-neutral-400">
                                        {{ $habit->category }}
                                    </span>
                                </div>
                                <p class="mt-1 text-[11px] text-neutral-400">Added on Day {{ $habit->created_on_day }}</p>
                            </div>
                            <div class="flex items-center gap-2 text-xs">
                                <button type="button" wire:click="openEdit({{ $habit->id }})" class="text-neutral-500 hover:text-neutral-900 dark:hover:text-white">Edit</button>
                                <button type="button" wire:click="toggleActive({{ $habit->id }})" class="text-neutral-400 hover:text-neutral-700 dark:hover:text-neutral-200">Pause</button>
                            </div>
                        </div>

                        <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
                            <div class="rounded-xl bg-neutral-50 p-2.5 dark:bg-neutral-900/70">
                                <p class="text-[10px] uppercase tracking-wider text-neutral-400">Normal</p>
                                <p class="mt-0.5 font-medium text-neutral-800 dark:text-neutral-200">{{ $habit->normal_target }}</p>
                            </div>
                            <div class="rounded-xl bg-neutral-50 p-2.5 dark:bg-neutral-900/70">
                                <p class="text-[10px] uppercase tracking-wider text-neutral-400">Rough Day (Floor)</p>
                                <p class="mt-0.5 font-medium text-neutral-800 dark:text-neutral-200">{{ $habit->floor_target }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Paused Habits --}}
        @if($pausedHabits->isNotEmpty())
            <div class="pt-4">
                <p class="mb-2 text-xs font-medium uppercase tracking-wider text-neutral-400">Paused</p>
                <div class="space-y-2">
                    @foreach($pausedHabits as $habit)
                        <div class="flex items-center justify-between rounded-xl border border-neutral-100 px-3.5 py-2.5 text-xs dark:border-neutral-800/80">
                            <span class="text-neutral-500">{{ $habit->name }} ({{ ucfirst($habit->category) }})</span>
                            <button type="button" wire:click="toggleActive({{ $habit->id }})" class="font-medium text-neutral-700 hover:text-neutral-900 dark:text-neutral-300 dark:hover:text-white">
                                Resume
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endif
</div>
