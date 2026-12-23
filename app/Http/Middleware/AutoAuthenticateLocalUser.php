<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\GoogleDriveSyncService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AutoAuthenticateLocalUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check() && filter_var(env('DAY184_SINGLE_USER', true), FILTER_VALIDATE_BOOL)) {
            $user = User::query()->first();

            if (! $user) {
                $user = User::create([
                    'name' => '',
                    'email' => 'local@day184.app',
                    'password' => Hash::make(Str::random(32)),
                    'currency_symbol' => '₹',
                    'cycle_start_date' => now()->toDateString(),
                ]);
            }

            Auth::login($user, remember: true);
        }

        // Lightweight once-per-day auto-sync on first app open if enabled
        if ($request->isMethod('GET') && ! $request->ajax() && Auth::check()) {
            $user = Auth::user();
            if (
                $user->auto_sync_enabled
                && ! empty($user->google_drive_token)
                && ($user->last_synced_at === null || $user->last_synced_at->lt(now()->startOfDay()))
            ) {
                try {
                    app(GoogleDriveSyncService::class)->sync($user);
                } catch (Throwable) {
                    // Never block app open if offline or Drive is unreachable
                }
            }
        }

        return $next($request);
    }
}
