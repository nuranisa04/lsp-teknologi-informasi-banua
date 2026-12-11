<?php

namespace App\Http\Controllers;

use App\Models\GoogleCalendarAccount;
use App\Models\GoogleCalendarSync;
use App\Services\GoogleCalendarOAuthService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\RedirectResponse;

class GoogleCalendarController extends Controller
{
    public function connect(Request $request, GoogleCalendarOAuthService $googleOAuth): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $state = Str::random(64);
        $request->session()->put('google_calendar_oauth_state', $state);

        try {
            return redirect()->away($googleOAuth->authorizationUrl($state));
        } catch (RuntimeException $exception) {
            $request->session()->forget('google_calendar_oauth_state');

            return redirect()->route('crm.meetings')->withErrors([
                'calendar' => $exception->getMessage(),
            ]);
        }
    }

    public function callback(Request $request, GoogleCalendarOAuthService $googleOAuth): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $expectedState = $request->session()->pull('google_calendar_oauth_state');

        if ($request->filled('error')) {
            return redirect()->route('crm.meetings')->withErrors([
                'calendar' => 'Koneksi Google Calendar dibatalkan atau tidak diizinkan.',
            ]);
        }

        $receivedState = $request->query('state');
        if (
            ! is_string($expectedState) ||
            ! is_string($receivedState) ||
            ! hash_equals($expectedState, $receivedState)
        ) {
            return redirect()->route('crm.meetings')->withErrors([
                'calendar' => 'Sesi OAuth Calendar tidak valid. Coba hubungkan kembali.',
            ]);
        }

        $code = $request->query('code');
        if (! is_string($code) || $code === '') {
            return redirect()->route('crm.meetings')->withErrors([
                'calendar' => 'Google tidak mengirimkan kode otorisasi Calendar.',
            ]);
        }

        try {
            $tokens = $googleOAuth->exchangeCode($code);
            $accessToken = $tokens['access_token'] ?? null;
            $grantedScopes = $tokens['scope'] ?? null;

            if (! is_string($accessToken) || $accessToken === '') {
                throw new RuntimeException('Google tidak memberikan token akses Calendar.');
            }

            if (
                ! is_string($grantedScopes) ||
                ! in_array(
                    GoogleCalendarOAuthService::CALENDAR_EVENTS_SCOPE,
                    explode(' ', $grantedScopes),
                    true
                )
            ) {
                throw new RuntimeException('Izin Google Calendar Events belum diberikan.');
            }

            $identity = $googleOAuth->userInfo($accessToken);
            $googleId = $identity['sub'] ?? null;
            $email = $identity['email'] ?? null;

            if (
                ! is_string($googleId) ||
                ! is_string($email) ||
                ($identity['email_verified'] ?? false) !== true
            ) {
                throw new RuntimeException('Akun Google Calendar harus memiliki email terverifikasi.');
            }

            $connectionOwnedByAnotherUser = GoogleCalendarAccount::query()
                ->where('google_id', $googleId)
                ->where('id_user', '!=', $request->user()->getAuthIdentifier())
                ->exists();
            if ($connectionOwnedByAnotherUser) {
                throw new RuntimeException('Akun Google Calendar ini sudah terhubung ke pengguna lain.');
            }

            $existingAccount = GoogleCalendarAccount::query()
                ->where('id_user', $request->user()->getAuthIdentifier())
                ->first();
            $isChangingAccount = $existingAccount !== null && $existingAccount->google_id !== $googleId;
            $existingRefreshToken = $existingAccount?->google_id === $googleId
                ? $existingAccount->refresh_token
                : null;
            $refreshToken = $tokens['refresh_token'] ?? $existingRefreshToken;

            if (! is_string($refreshToken) || $refreshToken === '') {
                throw new RuntimeException('Google tidak memberikan refresh token. Cabut akses aplikasi lalu coba hubungkan kembali.');
            }

            DB::transaction(function () use (
                $accessToken,
                $email,
                $existingAccount,
                $googleId,
                $grantedScopes,
                $isChangingAccount,
                $refreshToken,
                $request,
                $tokens
            ): void {
                if ($isChangingAccount && $existingAccount !== null) {
                    $this->resetAccountSynchronizations($existingAccount);
                }

                GoogleCalendarAccount::query()->updateOrCreate(
                    ['id_user' => $request->user()->getAuthIdentifier()],
                    [
                        'google_id' => $googleId,
                        'email_google' => $email,
                        'access_token' => $accessToken,
                        'refresh_token' => $refreshToken,
                        'token_expires_at' => now()->addSeconds((int) ($tokens['expires_in'] ?? 3600)),
                        'scope' => $grantedScopes,
                        'status_koneksi' => 'Terhubung',
                    ]
                );
            });

            return redirect()->route('crm.meetings')->with(
                'success',
                $isChangingAccount
                    ? 'Akun Google Calendar berhasil diganti.'
                    : 'Akun Google Calendar berhasil dihubungkan.'
            );
        } catch (RequestException|ConnectionException|RuntimeException $exception) {
            $safeMessage = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Google Calendar gagal dihubungkan. Periksa koneksi dan konfigurasi OAuth.';

            return redirect()->route('crm.meetings')->withErrors([
                'calendar' => $safeMessage,
            ]);
        }
    }

    public function disconnect(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $account = GoogleCalendarAccount::query()
            ->where('id_user', $request->user()->getAuthIdentifier())
            ->first();

        if ($account === null) {
            return redirect()->route('crm.meetings')->withErrors([
                'calendar' => 'Tidak ada akun Google Calendar yang sedang terhubung.',
            ]);
        }

        DB::transaction(function () use ($account): void {
            $this->resetAccountSynchronizations($account);
            $account->delete();
        });

        return redirect()->route('crm.meetings')->with(
            'success',
            'Akun Google Calendar berhasil diputuskan dari aplikasi. Event yang sudah ada tetap tersimpan di akun Google.'
        );
    }

    private function resetAccountSynchronizations(GoogleCalendarAccount $account): void
    {
        GoogleCalendarSync::query()
            ->where('id_akun_google_calendar', $account->getKey())
            ->update([
                'id_akun_google_calendar' => null,
                'google_event_id' => null,
                'calendar_id' => 'primary',
                'status_sinkronisasi' => 'Belum Sinkron',
                'waktu_sinkronisasi' => null,
                'link_event' => null,
                'updated_at' => now(),
            ]);
    }
}
