<x-layouts.app title="Create account">
    <div class="mx-auto flex min-h-[75vh] max-w-sm flex-col justify-center">
        <div class="mb-8">
            <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-xl bg-neutral-900 text-xs font-semibold text-white dark:bg-neutral-100 dark:text-neutral-900">
                184
            </div>
            <h1 class="text-xl font-semibold tracking-tight">Start your 184 days</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">No badges. No noise. Just an honest mirror.</p>
        </div>

        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf
            <div>
                <label for="name" class="block text-xs font-medium text-neutral-600 dark:text-neutral-400">Name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus
                       class="mt-1 w-full rounded-xl border border-neutral-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                @error('name') <p class="mt-1 text-xs text-neutral-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="block text-xs font-medium text-neutral-600 dark:text-neutral-400">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required
                       class="mt-1 w-full rounded-xl border border-neutral-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                @error('email') <p class="mt-1 text-xs text-neutral-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-medium text-neutral-600 dark:text-neutral-400">Password</label>
                <input id="password" name="password" type="password" required
                       class="mt-1 w-full rounded-xl border border-neutral-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
                @error('password') <p class="mt-1 text-xs text-neutral-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-medium text-neutral-600 dark:text-neutral-400">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required
                       class="mt-1 w-full rounded-xl border border-neutral-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-neutral-900 dark:border-neutral-800 dark:bg-neutral-900 dark:focus:border-neutral-100">
            </div>

            <button type="submit"
                    class="w-full rounded-xl bg-neutral-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-neutral-800 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-white">
                Create account
            </button>
        </form>

        <p class="mt-6 text-center text-xs text-neutral-500">
            Already have an account? <a href="{{ route('login') }}" class="underline hover:text-neutral-900 dark:hover:text-white">Sign in</a>
        </p>
    </div>
</x-layouts.app>
