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
                <div class="mb-5 flex items-center justify-between">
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
                    {{-- Tag Chips --}}
                    <div>
                        @if($tags->isNotEmpty())
                            <div class="mb-2.5 flex flex-wrap gap-1.5 max-h-28 overflow-y-auto">
                                @foreach($tags as $tag)
                                    <button type="button"
                                            wire:click="selectTag({{ $tag->id }})"
                                            class="rounded-full border px-3 py-1.5 text-xs font-medium transition {{ $selectedTagId === $tag->id && $newTagName === '' ? 'border-neutral-900 bg-neutral-900 text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900' : 'border-neutral-200 bg-white text-neutral-700 hover:border-neutral-400 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300' }}">
                                        {{ $tag->name }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <input type="text"
                               wire:model.live="newTagName"
                               placeholder="{{ $tags->isNotEmpty() ? 'Or type a new tag...' : 'Type a tag (e.g., '.($type === 'time' ? 'Scrolling' : 'Tea').')...' }}"
                               class="w-full rounded-xl border border-neutral-200 bg-neutral-50 px-3.5 py-2 text-sm outline-none transition focus:border-neutral-900 focus:bg-white dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                        @error('tag') <p class="mt-1 text-xs text-neutral-500">{{ $message }}</p> @enderror
                    </div>

                    {{-- Duration (Time) or Amount (Money) --}}
                    @if($type === 'time')
                        <div>
                            <div class="mb-2 flex items-center gap-1.5">
                                @foreach([15 => '15m', 30 => '30m', 60 => '1h', 120 => '2h'] as $mins => $label)
                                    <button type="button"
                                            wire:click="setDuration({{ $mins }})"
                                            class="flex-1 rounded-xl border py-2 text-xs font-medium transition {{ (int) $durationMinutes === $mins ? 'border-neutral-900 bg-neutral-900 text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900' : 'border-neutral-200 text-neutral-600 hover:border-neutral-400 dark:border-neutral-800 dark:text-neutral-400' }}">
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </div>
                            <div class="relative">
                                <input type="number"
                                       wire:model="durationMinutes"
                                       min="1"
                                       max="1440"
                                       inputmode="numeric"
                                       placeholder="Minutes"
                                       class="w-full rounded-xl border border-neutral-200 bg-white px-3.5 py-2.5 pr-16 text-sm outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                                <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-xs text-neutral-400">mins</span>
                            </div>
                            @error('durationMinutes') <p class="mt-1 text-xs text-neutral-500">{{ $message }}</p> @enderror
                        </div>
                    @else
                        <div>
                            <div class="relative">
                                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-medium text-neutral-400">{{ $currencySymbol }}</span>
                                <input type="number"
                                       step="any"
                                       min="0.01"
                                       inputmode="decimal"
                                       wire:model="amount"
                                       placeholder="0"
                                       autofocus
                                       class="w-full rounded-xl border border-neutral-200 bg-white py-2.5 pl-9 pr-3.5 text-base font-medium outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                            </div>
                            @error('amount') <p class="mt-1 text-xs text-neutral-500">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    {{-- Note & Timestamp --}}
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <input type="text"
                               wire:model="note"
                               placeholder="Optional 1-line note"
                               maxlength="255"
                               class="w-full rounded-xl border border-neutral-200 bg-white px-3.5 py-2 text-xs outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                        <input type="datetime-local"
                               wire:model="loggedAt"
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
