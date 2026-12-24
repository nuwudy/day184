<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#111111" media="(prefers-color-scheme: dark)">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" type="image/svg+xml" href="/icons/icon.svg">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>{{ isset($title) ? $title.' · Day 184' : 'Day 184' }}</title>

    <script>
        (function () {
            const saved = localStorage.getItem('day184-theme');
            if (saved === 'dark') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-full bg-white text-neutral-900 dark:bg-[#0f0f0f] dark:text-neutral-100"
      x-data="{
          dark: document.documentElement.classList.contains('dark'),
          toastMessage: '',
          toastVisible: false,
          toastTimer: null,
          toggleTheme() {
              this.dark = !this.dark;
              document.documentElement.classList.toggle('dark', this.dark);
              localStorage.setItem('day184-theme', this.dark ? 'dark' : 'light');
          },
          showToast(msg) {
              this.toastMessage = msg;
              this.toastVisible = true;
              clearTimeout(this.toastTimer);
              this.toastTimer = setTimeout(() => { this.toastVisible = false; }, 2200);
          }
      }"
      x-on:toast.window="showToast($event.detail.message || $event.detail[0] || 'Saved.')"
>
    @php
        $user = auth()->user();
        $showShell = $user && ! $user->needsOnboarding() && ! request()->routeIs('onboarding', 'login', 'register');
    @endphp

    @if($showShell)
        {{-- Desktop Slim Left Icon Rail (>= 768px) --}}
        <aside class="no-print hidden md:flex fixed inset-y-0 left-0 z-30 w-20 flex-col items-center justify-between border-r border-neutral-200/80 bg-white/95 py-5 backdrop-blur dark:border-neutral-800 dark:bg-[#0f0f0f]/95">
            <div class="flex flex-col items-center gap-6">
                <a href="{{ route('today') }}" class="flex h-10 w-10 items-center justify-center rounded-xl bg-neutral-900 text-xs font-semibold tracking-tight text-white dark:bg-neutral-100 dark:text-neutral-900" title="Day 184">
                    184
                </a>

                <nav class="flex flex-col items-center gap-2" aria-label="Primary">
                    <a href="{{ route('today') }}"
                       class="group flex w-14 flex-col items-center gap-1 rounded-xl py-2 text-[11px] font-medium transition {{ request()->routeIs('today') ? 'bg-neutral-100 text-neutral-950 dark:bg-neutral-800 dark:text-white' : 'text-neutral-500 hover:bg-neutral-50 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-900 dark:hover:text-neutral-100' }}">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="12" r="9" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                        </svg>
                        <span>Today</span>
                    </a>

                    <a href="{{ route('mirror') }}"
                       class="group flex w-14 flex-col items-center gap-1 rounded-xl py-2 text-[11px] font-medium transition {{ request()->routeIs('mirror') ? 'bg-neutral-100 text-neutral-950 dark:bg-neutral-800 dark:text-white' : 'text-neutral-500 hover:bg-neutral-50 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-900 dark:hover:text-neutral-100' }}">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <rect x="4" y="4" width="6" height="6" rx="1.5" />
                            <rect x="14" y="4" width="6" height="6" rx="1.5" />
                            <rect x="4" y="14" width="6" height="6" rx="1.5" />
                            <rect x="14" y="14" width="6" height="6" rx="1.5" />
                        </svg>
                        <span>Mirror</span>
                    </a>

                    <a href="{{ route('grow') }}"
                       class="group flex w-14 flex-col items-center gap-1 rounded-xl py-2 text-[11px] font-medium transition {{ request()->routeIs('grow') ? 'bg-neutral-100 text-neutral-950 dark:bg-neutral-800 dark:text-white' : 'text-neutral-500 hover:bg-neutral-50 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-900 dark:hover:text-neutral-100' }}">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 20V9m0 0c0-3.5 3-5.5 6-5.5 0 3.5-2 6-6 5.5Zm0 3c0-3-2.5-5-5.5-5 0 3 2 5 5.5 5Z" />
                        </svg>
                        <span>Grow</span>
                    </a>
                </nav>

                {{-- Desktop Quick Log + Button --}}
                <button type="button"
                        x-on:click="$dispatch('open-quick-log')"
                        class="flex h-12 w-12 items-center justify-center rounded-full bg-neutral-900 text-white shadow-sm transition hover:scale-105 hover:bg-neutral-800 active:scale-95 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-white"
                        title="Quick Log (Time or Money)"
                        aria-label="Quick Log">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                    </svg>
                </button>
            </div>

            <div class="flex flex-col items-center gap-2">
                <button type="button"
                        x-on:click="toggleTheme()"
                        class="flex h-10 w-10 items-center justify-center rounded-xl text-neutral-500 transition hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800 dark:hover:text-white"
                        title="Toggle theme"
                        aria-label="Toggle theme">
                    <svg x-show="!dark" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z" />
                    </svg>
                    <svg x-show="dark" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <circle cx="12" cy="12" r="4" />
                        <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41" />
                    </svg>
                </button>

                <a href="{{ route('settings') }}"
                   class="flex h-10 w-10 items-center justify-center rounded-xl transition {{ request()->routeIs('settings') ? 'bg-neutral-100 text-neutral-950 dark:bg-neutral-800 dark:text-white' : 'text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800 dark:hover:text-white' }}"
                   title="Settings"
                   aria-label="Settings">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 0 0-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 0 0-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 0 0-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 0 0-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 0 0 1.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065Z" />
                        <circle cx="12" cy="12" r="3" />
                    </svg>
                </a>
            </div>
        </aside>

        {{-- Top Bar (Mobile + Subtle Desktop Status) --}}
        <header class="no-print sticky top-0 z-20 border-b border-neutral-100 bg-white/90 backdrop-blur dark:border-neutral-800/80 dark:bg-[#0f0f0f]/90 md:pl-20">
            <div class="mx-auto flex max-w-xl items-center justify-between px-4 py-3">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-neutral-900 text-[10px] font-semibold tracking-tight text-white dark:bg-neutral-100 dark:text-neutral-900 md:hidden">
                        184
                    </span>
                    <div class="leading-tight">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-semibold tracking-tight text-neutral-900 dark:text-neutral-100">
                                Day {{ $user->currentDay() }} <span class="font-normal text-neutral-400">of 184</span>
                            </span>
                            @if($user->simulated_day !== null)
                                <span class="rounded-full bg-neutral-100 px-2 py-0.5 text-[10px] font-medium text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                                    Simulated
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400">
                            Phase {{ $user->currentPhase() }} · {{ $user->currentPhaseName() }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-1">
                    <button type="button"
                            x-on:click="toggleTheme()"
                            class="flex h-9 w-9 items-center justify-center rounded-full text-neutral-500 transition hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800 dark:hover:text-white md:hidden"
                            aria-label="Toggle theme">
                        <svg x-show="!dark" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z" />
                        </svg>
                        <svg x-show="dark" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="12" r="4" />
                            <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41" />
                        </svg>
                    </button>
                    <a href="{{ route('settings') }}"
                       class="flex h-9 w-9 items-center justify-center rounded-full text-neutral-500 transition hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800 dark:hover:text-white md:hidden"
                       aria-label="Settings">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 0 0-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 0 0-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 0 0-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 0 0-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 0 0 1.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065Z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                    </a>
                </div>
            </div>
        </header>

        {{-- Main Centered Content Column --}}
        <main class="mx-auto max-w-xl px-4 pb-28 pt-5 md:pb-12 md:pl-24">
            {{ $slot }}
        </main>

        {{-- Mobile Floating + Quick Log Button --}}
        <button type="button"
                x-on:click="$dispatch('open-quick-log')"
                class="no-print fixed bottom-20 right-5 z-30 flex h-14 w-14 items-center justify-center rounded-full bg-neutral-900 text-white shadow-lg transition hover:bg-neutral-800 active:scale-95 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-white md:hidden"
                aria-label="Quick Log">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
            </svg>
        </button>

        {{-- Mobile Bottom Navigation Bar (< 768px) --}}
        <nav class="no-print fixed inset-x-0 bottom-0 z-30 border-t border-neutral-200/80 bg-white/95 backdrop-blur dark:border-neutral-800 dark:bg-[#0f0f0f]/95 md:hidden"
             style="padding-bottom: env(safe-area-inset-bottom);"
             aria-label="Mobile navigation">
            <div class="mx-auto grid max-w-xl grid-cols-3">
                <a href="{{ route('today') }}"
                   class="flex flex-col items-center justify-center gap-1 py-2.5 text-[11px] font-medium transition {{ request()->routeIs('today') ? 'text-neutral-950 dark:text-white' : 'text-neutral-400 dark:text-neutral-500' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="{{ request()->routeIs('today') ? '2.2' : '1.7' }}">
                        <circle cx="12" cy="12" r="9" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                    </svg>
                    <span>Today</span>
                </a>

                <a href="{{ route('mirror') }}"
                   class="flex flex-col items-center justify-center gap-1 py-2.5 text-[11px] font-medium transition {{ request()->routeIs('mirror') ? 'text-neutral-950 dark:text-white' : 'text-neutral-400 dark:text-neutral-500' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="{{ request()->routeIs('mirror') ? '2.2' : '1.7' }}">
                        <rect x="4" y="4" width="6" height="6" rx="1.5" />
                        <rect x="14" y="4" width="6" height="6" rx="1.5" />
                        <rect x="4" y="14" width="6" height="6" rx="1.5" />
                        <rect x="14" y="14" width="6" height="6" rx="1.5" />
                    </svg>
                    <span>Mirror</span>
                </a>

                <a href="{{ route('grow') }}"
                   class="flex flex-col items-center justify-center gap-1 py-2.5 text-[11px] font-medium transition {{ request()->routeIs('grow') ? 'text-neutral-950 dark:text-white' : 'text-neutral-400 dark:text-neutral-500' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="{{ request()->routeIs('grow') ? '2.2' : '1.7' }}">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 20V9m0 0c0-3.5 3-5.5 6-5.5 0 3.5-2 6-6 5.5Zm0 3c0-3-2.5-5-5.5-5 0 3 2 5 5.5 5Z" />
                    </svg>
                    <span>Grow</span>
                </a>
            </div>
        </nav>

        {{-- Global Quick Log Modal --}}
        <livewire:quick-log-modal />
    @else
        <main class="mx-auto min-h-screen max-w-xl px-4 py-8">
            {{ $slot }}
        </main>
    @endif

    {{-- Quiet Zero-Judgment Toast --}}
    <div x-show="toastVisible"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-2"
         class="no-print fixed bottom-24 left-1/2 z-50 -translate-x-1/2 rounded-full bg-neutral-900 px-4 py-2 text-xs font-medium text-white shadow-md dark:bg-neutral-100 dark:text-neutral-900 md:bottom-8">
        <span x-text="toastMessage"></span>
    </div>

    @livewireScripts
    @auth
        @if(! auth()->user()->timezone)
            <script>
                (function () {
                    try {
                        const tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
                        if (tz) {
                            fetch('{{ route('settings.timezone') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                },
                                body: JSON.stringify({ timezone: tz }),
                            }).catch(() => {});
                        }
                    } catch (e) {}
                })();
            </script>
        @endif
    @endauth
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            });
        }
    </script>
</body>
</html>
