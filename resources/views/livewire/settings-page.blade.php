<div class="space-y-8">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-semibold tracking-tight text-neutral-900 dark:text-neutral-100">Settings</h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400">Profile, tags, backups, and testing controls.</p>
        </div>
        @if(! $singleUserMode)
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded-full border border-neutral-200 px-3 py-1.5 text-xs text-neutral-500 hover:border-neutral-900 hover:text-neutral-900 dark:border-neutral-800 dark:hover:border-neutral-100 dark:hover:text-white">
                    Sign out
                </button>
            </form>
        @endif
    </div>

    {{-- Profile --}}
    <section class="rounded-2xl border border-neutral-200/80 p-4 dark:border-neutral-800">
        <h2 class="text-xs font-medium uppercase tracking-wider text-neutral-400">Profile</h2>

        <form wire:submit.prevent="saveProfile" class="mt-4 space-y-3.5">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label class="block text-xs text-neutral-500 dark:text-neutral-400">Name</label>
                    <input type="text" wire:model="name"
                           class="mt-1 w-full rounded-xl border border-neutral-200 bg-white px-3.5 py-2 text-sm outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                </div>
                <div>
                    <label class="block text-xs text-neutral-500 dark:text-neutral-400">Currency</label>
                    <input type="text" wire:model="currencySymbol" maxlength="5"
                           class="mt-1 w-full rounded-xl border border-neutral-200 bg-white px-3.5 py-2 text-center text-sm outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="block text-xs text-neutral-500 dark:text-neutral-400">Day 1 Start Date</label>
                    <input type="date" wire:model="cycleStartDate"
                           class="mt-1 w-full rounded-xl border border-neutral-200 bg-white px-3.5 py-2 text-sm outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                </div>
                <div>
                    <label class="block text-xs text-neutral-500 dark:text-neutral-400">Timezone</label>
                    <select wire:model="timezone"
                            class="mt-1 w-full rounded-xl border border-neutral-200 bg-white px-3 py-2 text-sm outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                        @foreach(['Asia/Kolkata', 'Asia/Dubai', 'Asia/Singapore', 'Europe/London', 'Europe/Berlin', 'America/New_York', 'America/Chicago', 'America/Los_Angeles', 'Australia/Sydney', 'UTC'] as $tzOption)
                            <option value="{{ $tzOption }}">{{ $tzOption }}</option>
                        @endforeach
                        @if(! in_array($timezone, ['Asia/Kolkata', 'Asia/Dubai', 'Asia/Singapore', 'Europe/London', 'Europe/Berlin', 'America/New_York', 'America/Chicago', 'America/Los_Angeles', 'Australia/Sydney', 'UTC'], true))
                            <option value="{{ $timezone }}">{{ $timezone }}</option>
                        @endif
                    </select>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit"
                        class="rounded-xl bg-neutral-900 px-4 py-2 text-xs font-medium text-white transition hover:bg-neutral-800 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-white">
                    Save profile
                </button>
            </div>
        </form>
    </section>

    {{-- Custom Tags --}}
    <section class="rounded-2xl border border-neutral-200/80 p-4 dark:border-neutral-800">
        <div class="flex items-center justify-between">
            <h2 class="text-xs font-medium uppercase tracking-wider text-neutral-400">Custom Tags</h2>
            <div class="inline-flex rounded-full bg-neutral-100 p-0.5 text-[11px] dark:bg-neutral-900">
                <button type="button" wire:click="$set('tagTab', 'time')"
                        class="rounded-full px-3 py-1 font-medium {{ $tagTab === 'time' ? 'bg-white text-neutral-900 shadow-xs dark:bg-neutral-800 dark:text-white' : 'text-neutral-500' }}">
                    Time
                </button>
                <button type="button" wire:click="$set('tagTab', 'money')"
                        class="rounded-full px-3 py-1 font-medium {{ $tagTab === 'money' ? 'bg-white text-neutral-900 shadow-xs dark:bg-neutral-800 dark:text-white' : 'text-neutral-500' }}">
                    Spent
                </button>
                <button type="button" wire:click="$set('tagTab', 'income')"
                        class="rounded-full px-3 py-1 font-medium {{ $tagTab === 'income' ? 'bg-white text-neutral-900 shadow-xs dark:bg-neutral-800 dark:text-white' : 'text-neutral-500' }}">
                    Earned
                </button>
            </div>
        </div>

        <form wire:submit.prevent="addTag" class="mt-3 flex gap-2">
            <input type="text" wire:model="newTagName" placeholder="Add new {{ $tagTab }} tag..."
                   class="flex-1 rounded-xl border border-neutral-200 bg-white px-3.5 py-2 text-xs outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
            <button type="submit"
                    class="rounded-xl border border-neutral-200 px-3.5 py-2 text-xs font-medium hover:bg-neutral-50 dark:border-neutral-700 dark:hover:bg-neutral-800">
                Add
            </button>
        </form>

        <div class="mt-3 divide-y divide-neutral-100 dark:divide-neutral-800/80">
            @forelse($tags as $tag)
                <div class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                    @if($renamingTagId === $tag->id)
                        <form wire:submit.prevent="saveRename" class="flex flex-1 items-center gap-2">
                            <input type="text" wire:model="renamingTagName"
                                   class="flex-1 rounded-lg border border-neutral-300 bg-white px-2.5 py-1 text-xs outline-none dark:border-neutral-700 dark:bg-neutral-900">
                            <button type="submit" class="text-xs font-medium text-neutral-900 dark:text-white">Save</button>
                            <button type="button" wire:click="$set('renamingTagId', null)" class="text-xs text-neutral-400">Cancel</button>
                        </form>
                    @else
                        <div class="min-w-0">
                            <span class="text-xs font-medium {{ $tag->is_archived ? 'line-through text-neutral-400' : 'text-neutral-900 dark:text-neutral-100' }}">
                                {{ $tag->name }}
                            </span>
                        </div>

                        <div class="flex items-center gap-1.5 text-[11px]">
                            @if($tagTab !== 'income')
                                <button type="button" wire:click="setAuditStatus({{ $tag->id }}, 'essential')"
                                        class="rounded-md border px-2 py-0.5 transition {{ $tag->audit_status === 'essential' ? 'border-neutral-900 bg-neutral-900 text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900' : 'border-neutral-200 text-neutral-500 dark:border-neutral-800' }}">
                                    Essential
                                </button>
                                <button type="button" wire:click="setAuditStatus({{ $tag->id }}, 'unnecessary')"
                                        class="rounded-md border px-2 py-0.5 transition {{ $tag->audit_status === 'unnecessary' ? 'border-neutral-900 bg-neutral-900 text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900' : 'border-neutral-200 text-neutral-500 dark:border-neutral-800' }}">
                                    Unnecessary
                                </button>
                            @endif
                            <button type="button" wire:click="startRename({{ $tag->id }})" class="px-1 text-neutral-400 hover:text-neutral-900 dark:hover:text-white">
                                Rename
                            </button>
                            <button type="button" wire:click="toggleArchiveTag({{ $tag->id }})" class="px-1 text-neutral-400 hover:text-neutral-900 dark:hover:text-white">
                                {{ $tag->is_archived ? 'Restore' : 'Archive' }}
                            </button>
                        </div>
                    @endif
                </div>
            @empty
                <p class="py-4 text-center text-xs text-neutral-400">No {{ $tagTab }} tags yet.</p>
            @endforelse
        </div>
    </section>

    {{-- Google Drive Backup & Sync --}}
    <section class="rounded-2xl border border-neutral-200/80 p-4 dark:border-neutral-800">
        <div class="flex items-start justify-between gap-2">
            <div>
                <h2 class="text-xs font-medium uppercase tracking-wider text-neutral-400">Google Drive Sync</h2>
                <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">
                    Backs up <code class="text-[11px]">day184_data.json</code> &amp; <code class="text-[11px]">day184_backup.sqlite</code> to <code class="text-[11px]">Day184_Backups</code>.
                </p>
            </div>
            @if($driveConnected)
                <span class="rounded-full bg-neutral-900 px-2.5 py-0.5 text-[10px] font-medium text-white dark:bg-neutral-100 dark:text-neutral-900">
                    Connected
                </span>
            @endif
        </div>

        @if($driveStatus)
            <div class="mt-3 rounded-xl bg-neutral-100 px-3 py-2 text-xs text-neutral-800 dark:bg-neutral-900 dark:text-neutral-200">
                {{ $driveStatus }}
            </div>
        @endif

        @if($driveError)
            <div class="mt-3 rounded-xl border border-neutral-300 bg-neutral-50 px-3 py-2 text-xs text-neutral-700 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300">
                {{ $driveError }}
            </div>
        @endif

        <div class="mt-4 space-y-3">
            @if(! $driveConnected)
                @if(! $driveConfigured)
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">
                        Add <code class="rounded bg-neutral-100 px-1 py-0.5 dark:bg-neutral-800">GOOGLE_CLIENT_ID</code> and <code class="rounded bg-neutral-100 px-1 py-0.5 dark:bg-neutral-800">GOOGLE_CLIENT_SECRET</code> in <code class="rounded bg-neutral-100 px-1 py-0.5 dark:bg-neutral-800">.env</code> to connect Google Drive. See <code class="rounded bg-neutral-100 px-1 py-0.5 dark:bg-neutral-800">README.md</code> for setup steps.
                    </p>
                @else
                    <a href="{{ route('google-drive.connect') }}"
                       class="inline-flex items-center rounded-xl bg-neutral-900 px-4 py-2 text-xs font-medium text-white transition hover:bg-neutral-800 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-white">
                        Connect Google Drive
                    </a>
                @endif
            @else
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-neutral-500 dark:text-neutral-400">
                        Last synced:
                        <strong class="font-medium text-neutral-900 dark:text-neutral-100">
                            {{ $user->last_synced_at ? $user->last_synced_at->diffForHumans() : 'Never' }}
                        </strong>
                    </span>

                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="syncNow" wire:loading.attr="disabled"
                                class="rounded-xl bg-neutral-900 px-3.5 py-2 text-xs font-medium text-white transition hover:bg-neutral-800 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-white">
                            <span wire:loading.remove wire:target="syncNow">Sync Now</span>
                            <span wire:loading wire:target="syncNow">Syncing...</span>
                        </button>
                        <button type="button" wire:click="disconnectDrive"
                                class="rounded-xl border border-neutral-200 px-3 py-2 text-xs text-neutral-500 hover:text-neutral-900 dark:border-neutral-800 dark:hover:text-white">
                            Disconnect
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between border-t border-neutral-100 pt-3 dark:border-neutral-800/80">
                    <div>
                        <p class="text-xs font-medium text-neutral-900 dark:text-neutral-100">Daily Auto-Sync</p>
                        <p class="text-[11px] text-neutral-400">Runs once daily on first app open &amp; via <code class="text-[10px]">day184:sync-drive</code>.</p>
                    </div>
                    <button type="button"
                            wire:click="toggleAutoSync"
                            class="relative inline-flex h-6 w-11 items-center rounded-full transition {{ $autoSyncEnabled ? 'bg-neutral-900 dark:bg-neutral-100' : 'bg-neutral-200 dark:bg-neutral-800' }}">
                        <span class="inline-block h-4 w-4 transform rounded-full bg-white transition dark:bg-neutral-900 {{ $autoSyncEnabled ? 'translate-x-6' : 'translate-x-1' }}"></span>
                    </button>
                </div>

                {{-- Restore from Drive --}}
                <div class="border-t border-neutral-100 pt-3 dark:border-neutral-800/80">
                    @if(! $confirmRestore)
                        <button type="button" wire:click="$set('confirmRestore', true)"
                                class="text-xs font-medium text-neutral-500 underline hover:text-neutral-900 dark:hover:text-white">
                            Restore from Google Drive
                        </button>
                    @else
                        <div class="rounded-xl bg-neutral-50 p-3 dark:bg-neutral-900">
                            <p class="text-xs text-neutral-700 dark:text-neutral-300">
                                This replaces your local logs, tags, habits, and pulse checks with <code class="text-[11px]">day184_data.json</code> from Drive.
                            </p>
                            <div class="mt-2.5 flex gap-2">
                                <button type="button" wire:click="restoreFromDrive"
                                        class="rounded-lg bg-neutral-900 px-3 py-1.5 text-xs font-medium text-white dark:bg-neutral-100 dark:text-neutral-900">
                                    Confirm Restore
                                </button>
                                <button type="button" wire:click="$set('confirmRestore', false)"
                                        class="rounded-lg px-3 py-1.5 text-xs text-neutral-500">
                                    Cancel
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Local JSON Download Fallback --}}
            <div class="border-t border-neutral-100 pt-3 dark:border-neutral-800/80">
                <a href="{{ route('settings.export-json') }}"
                   class="inline-flex items-center gap-1.5 text-xs font-medium text-neutral-700 hover:text-neutral-950 dark:text-neutral-300 dark:hover:text-white">
                    <span>Download Local JSON Backup</span>
                    <span>&darr;</span>
                </a>
            </div>
        </div>
    </section>

    {{-- Developer Testing Mode (Collapsible) --}}
    <section class="rounded-2xl border border-neutral-200/80 p-4 dark:border-neutral-800">
        <button type="button"
                wire:click="$toggle('showDevMode')"
                class="flex w-full items-center justify-between text-left">
            <div>
                <h2 class="text-xs font-medium uppercase tracking-wider text-neutral-400">Developer Testing Mode</h2>
                <p class="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400">
                    Override current day to preview all 5 phases, then reset cleanly before Day 1.
                </p>
            </div>
            <span class="text-xs text-neutral-400">{{ $showDevMode ? 'Hide' : 'Open' }}</span>
        </button>

        @if($showDevMode)
            <div class="mt-4 space-y-4 border-t border-neutral-100 pt-4 dark:border-neutral-800/80">
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" wire:click="setSimulatedDay(null)"
                            class="rounded-full border px-3 py-1 text-xs font-medium {{ $user->simulated_day === null ? 'border-neutral-900 bg-neutral-900 text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900' : 'border-neutral-200 text-neutral-600 dark:border-neutral-800 dark:text-neutral-400' }}">
                        Real Day
                    </button>
                    @foreach([1 => 'Day 1', 14 => 'Day 14 (Pulse)', 15 => 'Day 15 (Audit)', 22 => 'Day 22 (Habits)', 89 => 'Day 89 (Halfway)', 156 => 'Day 156 (Autonomy)', 184 => 'Day 184 (Proof)'] as $d => $label)
                        <button type="button" wire:click="setSimulatedDay({{ $d }})"
                                class="rounded-full border px-3 py-1 text-xs font-medium {{ $user->simulated_day === $d ? 'border-neutral-900 bg-neutral-900 text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900' : 'border-neutral-200 text-neutral-600 dark:border-neutral-800 dark:text-neutral-400' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <form wire:submit.prevent="applyCustomSimDay" class="flex items-center gap-2">
                    <input type="number" min="1" max="184" wire:model="customSimDay" placeholder="Custom day (1–184)"
                           class="w-44 rounded-xl border border-neutral-200 bg-white px-3 py-1.5 text-xs outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                    <button type="submit"
                            class="rounded-xl border border-neutral-200 px-3 py-1.5 text-xs font-medium hover:bg-neutral-50 dark:border-neutral-700 dark:hover:bg-neutral-800">
                        Jump
                    </button>
                </form>

                <div class="border-t border-neutral-100 pt-3 dark:border-neutral-800/80">
                    @if(! $confirmReset)
                        <button type="button" wire:click="$set('confirmReset', true)"
                                class="rounded-xl border border-neutral-300 px-3.5 py-2 text-xs font-medium text-neutral-700 hover:border-neutral-900 hover:text-neutral-950 dark:border-neutral-700 dark:text-neutral-300 dark:hover:border-neutral-100 dark:hover:text-white">
                            Reset to Real Day 1
                        </button>
                    @else
                        <div class="rounded-xl bg-neutral-50 p-3 dark:bg-neutral-900">
                            <p class="text-xs text-neutral-700 dark:text-neutral-300">
                                Wipe all test logs, habits, check-ins, pulse checks, and reset Day 1 to today? Your custom tags will be kept.
                            </p>
                            <div class="mt-2.5 flex gap-2">
                                <button type="button" wire:click="resetToRealDayOne"
                                        class="rounded-lg bg-neutral-900 px-3 py-1.5 text-xs font-medium text-white dark:bg-neutral-100 dark:text-neutral-900">
                                    Yes, Reset to Day 1
                                </button>
                                <button type="button" wire:click="$set('confirmReset', false)"
                                        class="rounded-lg px-3 py-1.5 text-xs text-neutral-500">
                                    Cancel
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </section>
</div>
