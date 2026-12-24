<div>
    @if($open)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 backdrop-blur-[1px] sm:items-center"
             x-data
             x-on:keydown.escape.window="$wire.close()">
            {{-- Backdrop click --}}
            <div class="fixed inset-0" wire:click="close"></div>

            {{-- Sheet / Dialog --}}
            <div class="relative z-10 w-full max-w-md rounded-t-3xl bg-white p-5 shadow-xl dark:border dark:border-neutral-800 dark:bg-[#161616] sm:rounded-3xl">
                {{-- Header & Toggle --}}
                <div class="mb-4 flex items-center justify-between">
                    <div class="inline-flex rounded-full bg-neutral-100 p-1 dark:bg-neutral-900">
                        <button type="button"
                                wire:click="setType('time')"
                                class="rounded-full px-4 py-1.5 text-xs font-medium transition {{ $type === 'time' ? 'bg-white text-neutral-900 shadow-xs dark:bg-neutral-800 dark:text-white' : 'text-neutral-500 hover:text-neutral-900 dark:text-neutral-400' }}">
                            Time
                        </button>
                        <button type="button"
                                wire:click="setType('money')"
                                class="rounded-full px-4 py-1.5 text-xs font-medium transition {{ $type === 'money' ? 'bg-white text-neutral-900 shadow-xs dark:bg-neutral-800 dark:text-white' : 'text-neutral-500 hover:text-neutral-900 dark:text-neutral-400' }}">
                            Money
                        </button>
                    </div>

                    <button type="button"
                            wire:click="close"
                            class="flex h-8 w-8 items-center justify-center rounded-full text-neutral-400 hover:bg-neutral-100 hover:text-neutral-700 dark:hover:bg-neutral-800 dark:hover:text-neutral-200"
                            aria-label="Close">
                        &times;
                    </button>
                </div>

                <form wire:submit.prevent="save" class="space-y-4">
                    {{-- Money Direction Toggle: Spent vs Earned --}}
                    @if($type === 'money')
                        <div class="grid grid-cols-2 gap-1.5 rounded-xl bg-neutral-100 p-1 dark:bg-neutral-900">
                            <button type="button"
                                    wire:click="setMoneyDirection('spent')"
                                    class="rounded-lg py-1.5 text-xs font-medium transition {{ $moneyDirection === 'spent' ? 'bg-white text-neutral-900 shadow-xs dark:bg-neutral-800 dark:text-white' : 'text-neutral-500 hover:text-neutral-900 dark:text-neutral-400' }}">
                                &minus; Spent
                            </button>
                            <button type="button"
                                    wire:click="setMoneyDirection('earned')"
                                    class="rounded-lg py-1.5 text-xs font-medium transition {{ $moneyDirection === 'earned' ? 'bg-white text-neutral-900 shadow-xs dark:bg-neutral-800 dark:text-white' : 'text-neutral-500 hover:text-neutral-900 dark:text-neutral-400' }}">
                                + Earned
                            </button>
                        </div>
                    @endif

                    {{-- Tag Chips --}}
                    <div>
                        @if($tags->isNotEmpty())
                            <div class="mb-2.5 flex max-h-28 flex-wrap gap-1.5 overflow-y-auto">
                                @foreach($tags as $tag)
                                    <button type="button"
                                            wire:click="selectTag({{ $tag->id }})"
                                            class="rounded-full border px-3 py-1.5 text-xs font-medium transition {{ $selectedTagId === $tag->id && $newTagName === '' ? 'border-neutral-900 bg-neutral-900 text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900' : 'border-neutral-200 bg-white text-neutral-700 hover:border-neutral-400 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300' }}">
                                        {{ $tag->name }}
                                    </button>
                                @endforeach
                            </div>
                        @elseif($type === 'money' && $moneyDirection === 'earned')
                            <div class="mb-2.5 flex flex-wrap gap-1.5">
                                @foreach(['Salary', 'Freelance', 'Refund', 'Gift'] as $suggestion)
                                    <button type="button"
                                            wire:click="pickSuggestedTag('{{ $suggestion }}')"
                                            class="rounded-full border px-3 py-1.5 text-xs font-medium transition {{ $newTagName === $suggestion ? 'border-neutral-900 bg-neutral-900 text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900' : 'border-neutral-200 text-neutral-500 hover:border-neutral-400 dark:border-neutral-800 dark:text-neutral-400' }}">
                                        + {{ $suggestion }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <input type="text"
                               wire:model.live="newTagName"
                               placeholder="{{ $tags->isNotEmpty() ? 'Or type a new tag...' : 'Type a tag (e.g., '.($type === 'time' ? 'Reading' : ($moneyDirection === 'earned' ? 'Salary' : 'Tea')).')...' }}"
                               class="w-full rounded-xl border border-neutral-200 bg-neutral-50 px-3.5 py-2 text-sm outline-none transition focus:border-neutral-900 focus:bg-white dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                        @error('tag') <p class="mt-1 text-xs text-neutral-500">{{ $message }}</p> @enderror
                    </div>

                    {{-- Time: Auto-Detected Chain Preview + Optional Manual Override --}}
                    @if($type === 'time')
                        <div class="rounded-2xl border border-neutral-200/80 bg-neutral-50/80 p-3 dark:border-neutral-800 dark:bg-neutral-900/60">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    @if(! $useManualDuration)
                                        @if($autoPreview && $autoPreview['started_local'] && $autoPreview['duration_minutes'] > 0)
                                            <p class="text-xs font-medium text-neutral-900 dark:text-neutral-100">
                                                {{ $autoPreview['started_local']->format('g:i A') }} &rarr; {{ $autoPreview['ended_local']->format('g:i A') }}
                                                <span class="ml-1 rounded-full bg-neutral-900 px-2 py-0.5 text-[11px] font-semibold text-white dark:bg-neutral-100 dark:text-neutral-900">
                                                    {{ \App\Models\User::formatDuration($autoPreview['duration_minutes']) }}
                                                </span>
                                            </p>
                                            <p class="mt-0.5 truncate text-[11px] text-neutral-500 dark:text-neutral-400">
                                                Auto-detected since {{ $autoPreview['previous_name'] ?? 'previous entry' }}
                                            </p>
                                        @else
                                            <p class="text-xs font-medium text-neutral-900 dark:text-neutral-100">
                                                Chain anchor · {{ $autoPreview ? $autoPreview['ended_local']->format('g:i A') : 'Now' }}
                                            </p>
                                            <p class="mt-0.5 text-[11px] text-neutral-500 dark:text-neutral-400">
                                                Next activity will auto-measure from this time.
                                            </p>
                                        @endif
                                    @else
                                        <p class="text-xs font-medium text-neutral-900 dark:text-neutral-100">
                                            Manual duration override
                                        </p>
                                    @endif
                                </div>

                                <button type="button"
                                        wire:click="toggleManualDuration"
                                        class="shrink-0 rounded-lg border border-neutral-200 bg-white px-2.5 py-1 text-[11px] font-medium text-neutral-600 transition hover:border-neutral-900 hover:text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 dark:hover:border-neutral-200">
                                    {{ $useManualDuration ? 'Use auto' : 'Manual' }}
                                </button>
                            </div>

                            @if($useManualDuration)
                                <div class="mt-3 space-y-2">
                                    <div class="flex items-center gap-1.5">
                                        @foreach([0 => '0m', 15 => '15m', 30 => '30m', 60 => '1h', 120 => '2h'] as $mins => $label)
                                            <button type="button"
                                                    wire:click="setDuration({{ $mins }})"
                                                    class="flex-1 rounded-lg border py-1.5 text-xs font-medium transition {{ (int) $durationMinutes === $mins ? 'border-neutral-900 bg-neutral-900 text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900' : 'border-neutral-200 bg-white text-neutral-600 hover:border-neutral-400 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-400' }}">
                                                {{ $label }}
                                            </button>
                                        @endforeach
                                    </div>
                                    <div class="relative">
                                        <input type="number"
                                               wire:model="durationMinutes"
                                               min="0"
                                               max="1440"
                                               inputmode="numeric"
                                               placeholder="Minutes"
                                               class="w-full rounded-xl border border-neutral-200 bg-white px-3.5 py-2 pr-16 text-sm outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                                        <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-xs text-neutral-400">mins</span>
                                    </div>
                                    @error('durationMinutes') <p class="mt-1 text-xs text-neutral-500">{{ $message }}</p> @enderror
                                </div>
                            @endif
                        </div>
                    @else
                        <div>
                            <div class="relative">
                                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-medium text-neutral-400">
                                    {{ $moneyDirection === 'earned' ? '+'.$currencySymbol : $currencySymbol }}
                                </span>
                                <input type="number"
                                       step="any"
                                       min="0.01"
                                       inputmode="decimal"
                                       wire:model="amount"
                                       placeholder="0"
                                       autofocus
                                       class="w-full rounded-xl border border-neutral-200 bg-white py-2.5 pl-10 pr-3.5 text-base font-medium outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                            </div>
                            @error('amount') <p class="mt-1 text-xs text-neutral-500">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    {{-- Note & Local Timestamp --}}
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <input type="text"
                               wire:model="note"
                               placeholder="Optional 1-line note"
                               maxlength="255"
                               class="w-full rounded-xl border border-neutral-200 bg-white px-3.5 py-2 text-xs outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                        <input type="datetime-local"
                               wire:model.live="loggedAt"
                               class="w-full rounded-xl border border-neutral-200 bg-white px-3 py-2 text-xs outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                    </div>

                    {{-- Actions --}}
                    <div class="flex items-center justify-between gap-2 pt-1">
                        @if($editingLogId)
                            <button type="button"
                                    wire:click="delete"
                                    class="rounded-xl px-3.5 py-2.5 text-xs font-medium text-neutral-500 transition hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800 dark:hover:text-white">
                                Delete
                            </button>
                        @else
                            <span></span>
                        @endif

                        <button type="submit"
                                class="flex-1 rounded-xl bg-neutral-900 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-neutral-800 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-white sm:flex-none">
                            {{ $editingLogId ? 'Save changes' : 'Log' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
