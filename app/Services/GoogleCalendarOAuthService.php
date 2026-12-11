<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleCalendarOAuthService
{
    public const CALENDAR_EVENTS_SCOPE = 'https://www.googleapis.com/auth/calendar.events';

    public function authorizationUrl(string $state): string
    {
        $this->ensureConfigured();

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google_calendar.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => implode(' ', [
                'openid',
                'email',
                'profile',
                self::CALENDAR_EVENTS_SCOPE,
            ]),
            'access_type' => 'offline',
            'prompt' => 'consent select_account',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function exchangeCode(string $code): array
    {
        $this->ensureConfigured();

        return Http::asForm()
            ->connectTimeout(5)
            ->timeout(10)
            ->post('https://oauth2.googleapis.com/token', [
                'code' => $code,
                'client_id' => config('services.google_calendar.client_id'),
                'client_secret' => config('services.google_calendar.client_secret'),
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
            ])
            ->throw()
            ->json();
    }

    /**
     * @return array<string, mixed>
     */
    public function userInfo(string $accessToken): array
    {
        return Http::withToken($accessToken)
            ->connectTimeout(5)
            ->timeout(10)
            ->get('https://openidconnect.googleapis.com/v1/userinfo')
            ->throw()
            ->json();
    }

    /**
     * @return array<string, mixed>
     */
    public function refreshAccessToken(string $refreshToken): array
    {
        $this->ensureConfigured();

        return Http::asForm()
            ->connectTimeout(5)
            ->timeout(10)
            ->post('https://oauth2.googleapis.com/token', [
                'client_id' => config('services.google_calendar.client_id'),
                'client_secret' => config('services.google_calendar.client_secret'),
                'refresh_token' => $refreshToken,
                'grant_type' => 'refresh_token',
            ])
            ->throw()
            ->json();
    }

    private function ensureConfigured(): void
    {
        if (
            ! filled(config('services.google_calendar.client_id')) ||
            ! filled(config('services.google_calendar.client_secret'))
        ) {
            throw new RuntimeException('Google Calendar OAuth belum dikonfigurasi.');
        }
    }

    private function redirectUri(): string
    {
        $redirectUri = config('services.google_calendar.redirect');

        return is_string($redirectUri) && $redirectUri !== ''
            ? $redirectUri
            : route('google-calendar.callback');
    }
}
