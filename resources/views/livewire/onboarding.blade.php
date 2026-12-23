<div class="mx-auto flex min-h-[82vh] max-w-md flex-col justify-between py-4">
    <div>
        {{-- Progress indicator --}}
        <div class="mb-10 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-neutral-900 text-xs font-semibold tracking-tight text-white dark:bg-neutral-100 dark:text-neutral-900">
                    184
                </span>
                <span class="text-xs font-medium text-neutral-500 dark:text-neutral-400">
                    Step {{ $step }} of 4
                </span>
            </div>
            <div class="flex gap-1.5">
                @for($i = 1; $i <= 4; $i++)
                    <span class="h-1 w-6 rounded-full transition {{ $i <= $step ? 'bg-neutral-900 dark:bg-neutral-100' : 'bg-neutral-200 dark:bg-neutral-800' }}"></span>
                @endfor
            </div>
        </div>

        {{-- Step 1: Name & Currency --}}
        @if($step === 1)
            <div class="space-y-6">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight text-neutral-900 dark:text-neutral-100">
                        Welcome to Day 184.
                    </h1>
                    <p class="mt-2 text-sm leading-relaxed text-neutral-500 dark:text-neutral-400">
                        A quiet mirror for the next 184 days. Let's set up your space in 30 seconds.
                    </p>
                </div>

                <div class="space-y-4">
                    <div>
                        <label for="onboarding-name" class="block text-xs font-medium text-neutral-600 dark:text-neutral-400">
                            Your name
                        </label>
                        <input id="onboarding-name"
                               type="text"
                               wire:model="name"
                               wire:keydown.enter="nextStep"
                               placeholder="What should we call you?"
                               autofocus
                               class="mt-1.5 w-full rounded-xl border border-neutral-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                        @error('name') <p class="mt-1 text-xs text-neutral-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="onboarding-currency" class="block text-xs font-medium text-neutral-600 dark:text-neutral-400">
                            Currency symbol
                        </label>
                        <div class="mt-1.5 flex items-center gap-2">
                            <input id="onboarding-currency"
                                   type="text"
                                   wire:model="currencySymbol"
                                   maxlength="5"
                                   class="w-20 rounded-xl border border-neutral-200 bg-white px-3 py-2.5 text-center text-sm font-medium outline-none transition focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                            <div class="flex gap-1.5">
                                @foreach(['₹', '$', '€', '£'] as $sym)
                                    <button type="button"
                                            wire:click="$set('currencySymbol', '{{ $sym }}')"
                                            class="rounded-lg border px-3 py-2 text-xs font-medium transition {{ $currencySymbol === $sym ? 'border-neutral-900 bg-neutral-900 text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900' : 'border-neutral-200 text-neutral-600 hover:border-neutral-400 dark:border-neutral-800 dark:text-neutral-400' }}">
                                        {{ $sym }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                        @error('currencySymbol') <p class="mt-1 text-xs text-neutral-500">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        @endif

        {{-- Step 2: Time Tags --}}
        @if($step === 2)
            <div class="space-y-6">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight text-neutral-900 dark:text-neutral-100">
                        What do you actually spend time on?
                    </h1>
                    <p class="mt-2 text-sm leading-relaxed text-neutral-500 dark:text-neutral-400">
                        Add honest tags — not what you wish you did, what you actually do. You can add more anytime.
                    </p>
                </div>

                <form wire:submit.prevent="addTimeTag" class="flex gap-2">
                    <input type="text"
                           wire:model="timeTagInput"
                           placeholder="e.g., Scrolling, Reading, Work..."
                           autofocus
                           class="flex-1 rounded-xl border border-neutral-200 bg-white px-4 py-2.5 text-sm outline-none transition focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                    <button type="submit"
                            class="rounded-xl border border-neutral-200 px-4 py-2.5 text-sm font-medium text-neutral-900 transition hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-100 dark:hover:bg-neutral-800">
                        Add
                    </button>
                </form>

                @if(count($timeTags) > 0)
                    <div class="flex flex-wrap gap-2">
                        @foreach($timeTags as $idx => $tag)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-neutral-900 px-3.5 py-1.5 text-xs font-medium text-white dark:bg-neutral-100 dark:text-neutral-900">
                                {{ $tag }}
                                <button type="button" wire:click="removeTimeTag({{ $idx }})" class="opacity-70 hover:opacity-100" aria-label="Remove {{ $tag }}">&times;</button>
                            </span>
                        @endforeach
                    </div>
                @endif

                <div class="pt-2">
                    <p class="mb-2 text-[11px] font-medium uppercase tracking-wider text-neutral-400">Suggestions</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach(['Scrolling', 'Reading', 'Work', 'Commute', 'YouTube', 'Exercise', 'Nap'] as $suggestion)
                            @if(! in_array($suggestion, $timeTags, true))
                                <button type="button"
                                        wire:click="addTimeTag('{{ $suggestion }}')"
                                        class="rounded-full border border-neutral-200 px-3 py-1.5 text-xs text-neutral-600 transition hover:border-neutral-900 hover:text-neutral-900 dark:border-neutral-800 dark:text-neutral-400 dark:hover:border-neutral-100 dark:hover:text-neutral-100">
                                    + {{ $suggestion }}
                                </button>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        {{-- Step 3: Money Tags --}}
        @if($step === 3)
            <div class="space-y-6">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight text-neutral-900 dark:text-neutral-100">
                        What do you actually spend money on?
                    </h1>
                    <p class="mt-2 text-sm leading-relaxed text-neutral-500 dark:text-neutral-400">
                        The small, everyday things count most. Be completely candid.
                    </p>
                </div>

                <form wire:submit.prevent="addMoneyTag" class="flex gap-2">
                    <input type="text"
                           wire:model="moneyTagInput"
                           placeholder="e.g., Tea, Cigarettes, Snacks..."
                           autofocus
                           class="flex-1 rounded-xl border border-neutral-200 bg-white px-4 py-2.5 text-sm outline-none transition focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                    <button type="submit"
                            class="rounded-xl border border-neutral-200 px-4 py-2.5 text-sm font-medium text-neutral-900 transition hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-100 dark:hover:bg-neutral-800">
                        Add
                    </button>
                </form>

                @if(count($moneyTags) > 0)
                    <div class="flex flex-wrap gap-2">
                        @foreach($moneyTags as $idx => $tag)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-neutral-900 px-3.5 py-1.5 text-xs font-medium text-white dark:bg-neutral-100 dark:text-neutral-900">
                                {{ $tag }}
                                <button type="button" wire:click="removeMoneyTag({{ $idx }})" class="opacity-70 hover:opacity-100" aria-label="Remove {{ $tag }}">&times;</button>
                            </span>
                        @endforeach
                    </div>
                @endif

                <div class="pt-2">
                    <p class="mb-2 text-[11px] font-medium uppercase tracking-wider text-neutral-400">Suggestions</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach(['Tea', 'Cigarettes', 'Snacks', 'Online Orders', 'Food Delivery', 'Coffee', 'Groceries'] as $suggestion)
                            @if(! in_array($suggestion, $moneyTags, true))
                                <button type="button"
                                        wire:click="addMoneyTag('{{ $suggestion }}')"
                                        class="rounded-full border border-neutral-200 px-3 py-1.5 text-xs text-neutral-600 transition hover:border-neutral-900 hover:text-neutral-900 dark:border-neutral-800 dark:text-neutral-400 dark:hover:border-neutral-100 dark:hover:text-neutral-100">
                                    + {{ $suggestion }}
                                </button>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        {{-- Step 4: Day 1 Start Date --}}
        @if($step === 4)
            <div class="space-y-6">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight text-neutral-900 dark:text-neutral-100">
                        Day 1 starts now.
                    </h1>
                    <p class="mt-3 text-base leading-relaxed text-neutral-700 dark:text-neutral-300">
                        "For the next 14 days, don't try to be better. Just watch and tap."
                    </p>
                </div>

                <div>
                    <label for="cycle-start" class="block text-xs font-medium text-neutral-600 dark:text-neutral-400">
                        Day 1 Start Date
                    </label>
                    <input id="cycle-start"
                           type="date"
                           wire:model="cycleStartDate"
                           class="mt-1.5 w-full rounded-xl border border-neutral-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                    @error('cycleStartDate') <p class="mt-1 text-xs text-neutral-500">{{ $message }}</p> @enderror
                </div>

                <div class="rounded-2xl bg-neutral-50 p-4 text-xs leading-relaxed text-neutral-600 dark:bg-neutral-900/80 dark:text-neutral-400">
                    No streaks. No badges. No red warnings. Just an honest record of where your time and money go — until Day 184.
                </div>
            </div>
        @endif
    </div>

    {{-- Bottom Navigation Controls --}}
    <div class="mt-10 flex items-center justify-between gap-3">
        @if($step > 1)
            <button type="button"
                    wire:click="previousStep"
                    class="rounded-xl px-4 py-3 text-sm font-medium text-neutral-500 transition hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-900 dark:hover:text-neutral-100">
                Back
            </button>
        @else
            <span></span>
        @endif

        @if($step < 4)
            <button type="button"
                    wire:click="nextStep"
                    class="rounded-xl bg-neutral-900 px-6 py-3 text-sm font-medium text-white transition hover:bg-neutral-800 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-white">
                Continue
            </button>
        @else
            <button type="button"
                    wire:click="complete"
                    class="rounded-xl bg-neutral-900 px-6 py-3 text-sm font-medium text-white transition hover:bg-neutral-800 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-white">
                Begin Day 1
            </button>
        @endif
    </div>
</div>
