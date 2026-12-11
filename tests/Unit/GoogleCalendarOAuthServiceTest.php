<?php

namespace Tests\Unit;

use App\Services\GoogleCalendarOAuthService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class GoogleCalendarOAuthServiceTest extends TestCase
{
    public function test_calendar_authorization_requests_offline_access_and_calendar_events_scope(): void
    {
        config([
            'services.google_calendar.client_id' => 'calendar-client-id',
            'services.google_calendar.client_secret' => 'calendar-client-secret',
            'services.google_calendar.redirect' => 'http://127.0.0.1:8000/google-calendar/callback',
        ]);

        $authorizationUrl = app(GoogleCalendarOAuthService::class)->authorizationUrl('csrf-state');
        parse_str((string) parse_url($authorizationUrl, PHP_URL_QUERY), $query);

        $this->assertSame('offline', $query['access_type']);
        $this->assertSame('csrf-state', $query['state']);
        $this->assertSame(
            'http://127.0.0.1:8000/google-calendar/callback',
            $query['redirect_uri']
        );
        $this->assertContains(
            GoogleCalendarOAuthService::CALENDAR_EVENTS_SCOPE,
            explode(' ', $query['scope'])
        );
    }

    public function test_calendar_token_exchange_uses_calendar_oauth_configuration(): void
    {
        config([
            'services.google_calendar.client_id' => 'calendar-client-id',
            'services.google_calendar.client_secret' => 'calendar-client-secret',
            'services.google_calendar.redirect' => 'http://127.0.0.1:8000/google-calendar/callback',
        ]);
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'calendar-access-token',
                'refresh_token' => 'calendar-refresh-token',
            ]),
        ]);

        $tokens = app(GoogleCalendarOAuthService::class)->exchangeCode('authorization-code');

        $this->assertSame('calendar-access-token', $tokens['access_token']);
        Http::assertSent(fn (Request $request): bool => $request['client_id'] === 'calendar-client-id'
            && $request['redirect_uri'] === 'http://127.0.0.1:8000/google-calendar/callback'
            && $request['grant_type'] === 'authorization_code'
        );
    }

    public function test_calendar_authorization_fails_when_credentials_are_missing(): void
    {
        config([
            'services.google_calendar.client_id' => null,
            'services.google_calendar.client_secret' => null,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Google Calendar OAuth belum dikonfigurasi.');

        app(GoogleCalendarOAuthService::class)->authorizationUrl('state');
    }
}
