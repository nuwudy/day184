<?php

namespace App\Http\Controllers;

use App\Services\GoogleDriveSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class GoogleDriveController extends Controller
{
    public function connect(Request $request, GoogleDriveSyncService $drive): RedirectResponse
    {
        if (! $drive->isConfigured()) {
            return redirect()->route('settings')
                ->with('drive_error', 'Add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET to .env first.');
        }

        $state = Str::random(32);
        $request->session()->put('google_drive_oauth_state', $state);

        return redirect()->away($drive->getAuthUrl($state));
    }

    public function callback(Request $request, GoogleDriveSyncService $drive): RedirectResponse
    {
        $expectedState = $request->session()->pull('google_drive_oauth_state');
        if (! $expectedState || $request->string('state')->toString() !== $expectedState) {
            return redirect()->route('settings')
                ->with('drive_error', 'OAuth state mismatch. Please try connecting again.');
        }

        if ($request->filled('error')) {
            return redirect()->route('settings')
                ->with('drive_error', 'Google Drive authorization was cancelled.');
        }

        try {
            $drive->exchangeCodeForToken(Auth::user(), $request->string('code')->toString());

            return redirect()->route('settings')
                ->with('drive_notice', 'Google Drive connected. Ready to sync to Day184_Backups.');
        } catch (Throwable $e) {
            return redirect()->route('settings')
                ->with('drive_error', $e->getMessage());
        }
    }

    public function downloadJson(GoogleDriveSyncService $drive): StreamedResponse
    {
        $payload = $drive->buildExportPayload(Auth::user());
        $filename = 'day184_data_'.now()->format('Y-m-d').'.json';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json',
        ]);
    }
}
