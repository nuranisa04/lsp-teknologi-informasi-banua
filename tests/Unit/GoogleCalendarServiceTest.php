<?php

namespace Tests\Unit;

use App\Models\GoogleCalendarAccount;
use App\Models\GoogleCalendarSync;
use App\Services\GoogleCalendarService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleCalendarServiceTest extends TestCase
{
    public function test_calendar_tokens_are_encrypted_and_hidden_from_serialized_accounts(): void
    {
        $account = new GoogleCalendarAccount;
        $account->access_token = 'access-token-plain-text';
        $account->refresh_token = 'refresh-token-plain-text';

        $this->assertNotSame('access-token-plain-text', $account->getAttributes()['access_token']);
        $this->assertNotSame('refresh-token-plain-text', $account->getAttributes()['refresh_token']);
        $this->assertArrayNotHasKey('access_token', $account->toArray());
        $this->assertArrayNotHasKey('refresh_token', $account->toArray());
    }

    public function test_deleting_a_meeting_event_uses_the_linked_calendar_event_id(): void
    {
        Http::fake([
            'https://www.googleapis.com/calendar/v3/calendars/primary/events/event-123*' => Http::response([], 204),
        ]);

        app(GoogleCalendarService::class)->deleteEvent(
            $this->calendarAccount(),
            $this->calendarSync()
        );

        Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE'
            && str_contains($request->url(), '/calendars/primary/events/event-123')
            && str_contains($request->url(), 'sendUpdates=all')
            && $request->hasHeader('Authorization', 'Bearer calendar-access-token')
        );
    }

    public function test_deleting_an_event_already_missing_from_google_is_idempotent(): void
    {
        Http::fake([
            'https://www.googleapis.com/calendar/v3/calendars/primary/events/event-123*' => Http::response([], 404),
        ]);

        app(GoogleCalendarService::class)->deleteEvent(
            $this->calendarAccount(),
            $this->calendarSync()
        );

        Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE');
    }

    private function calendarAccount(): GoogleCalendarAccount
    {
        $account = new GoogleCalendarAccount;
        $account->setRawAttributes([
            'access_token' => Crypt::encryptString('calendar-access-token'),
            'status_koneksi' => 'Terhubung',
            'token_expires_at' => now()->addHour(),
        ]);

        return $account;
    }

    private function calendarSync(): GoogleCalendarSync
    {
        $synchronization = new GoogleCalendarSync;
        $synchronization->setRawAttributes([
            'calendar_id' => 'primary',
            'google_event_id' => 'event-123',
        ]);

        return $synchronization;
    }
}
