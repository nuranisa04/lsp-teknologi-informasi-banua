<?php

namespace App\Services;

use App\Models\GoogleCalendarAccount;
use App\Models\GoogleCalendarSync;
use App\Models\Meeting;
use App\Models\Mitra;
use App\Models\PicMitra;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleCalendarService
{
    public function sync(Meeting $meeting, GoogleCalendarAccount $account, ?GoogleCalendarSync $previousSync = null): array
    {
        if ($account->status_koneksi !== 'Terhubung') {
            throw new RuntimeException('Akun Google Calendar tidak terhubung. Hubungkan kembali akun Calendar.');
        }

        $accessToken = $this->accessToken($account);
        $mitra = Mitra::query()->findOrFail($meeting->id_mitra);
        $pic = PicMitra::query()->findOrFail($meeting->id_pic);
        $timezone = config('services.google_calendar.timezone', 'Asia/Makassar');
        $meetingDate = $meeting->tanggal_meeting->toDateString();
        $start = CarbonImmutable::parse($meetingDate.' '.$meeting->waktu_mulai, $timezone);
        $end = CarbonImmutable::parse($meetingDate.' '.$meeting->waktu_selesai, $timezone);
        $event = [
            'summary' => "Meeting kerja sama - {$mitra->nama_mitra}",
            'description' => $meeting->agenda,
            'location' => $meeting->lokasi,
            'start' => ['dateTime' => $start->toRfc3339String(), 'timeZone' => $timezone],
            'end' => ['dateTime' => $end->toRfc3339String(), 'timeZone' => $timezone],
        ];

        if (filled($pic->email)) {
            $event['attendees'] = [['email' => $pic->email, 'displayName' => $pic->nama_pic]];
        }

        $calendarId = $previousSync?->calendar_id ?: 'primary';
        $eventUrl = 'https://www.googleapis.com/calendar/v3/calendars/'.rawurlencode($calendarId).'/events';
        $request = Http::withToken($accessToken)->timeout(20);

        if (filled($previousSync?->google_event_id)) {
            $response = $request->patch($eventUrl.'/'.rawurlencode($previousSync->google_event_id).'?sendUpdates=all', $event)->throw();
        } else {
            $response = $request->post($eventUrl.'?sendUpdates=all', $event)->throw();
        }

        $eventId = $response->json('id');

        if (! is_string($eventId) || $eventId === '') {
            throw new RuntimeException('Google Calendar tidak mengembalikan ID event.');
        }

        return [
            'google_event_id' => $eventId,
            'calendar_id' => $calendarId,
            'link_event' => $response->json('htmlLink'),
        ];
    }

    public function deleteEvent(GoogleCalendarAccount $account, GoogleCalendarSync $synchronization): void
    {
        if (blank($synchronization->google_event_id)) {
            return;
        }

        $accessToken = $this->accessToken($account);
        $calendarId = $synchronization->calendar_id ?: 'primary';
        $eventUrl = 'https://www.googleapis.com/calendar/v3/calendars/'
            .rawurlencode($calendarId)
            .'/events/'
            .rawurlencode($synchronization->google_event_id);

        $response = Http::withToken($accessToken)
            ->timeout(20)
            ->delete($eventUrl.'?sendUpdates=all');

        if ($response->status() !== 404) {
            $response->throw();
        }
    }

    private function accessToken(GoogleCalendarAccount $account): string
    {
        if (blank($account->access_token)) {
            throw new RuntimeException('Token Google Calendar tidak tersedia. Hubungkan kembali akun Calendar.');
        }

        if ($account->token_expires_at === null || $account->token_expires_at->isFuture()) {
            return $account->access_token;
        }

        if (blank($account->refresh_token)) {
            throw new RuntimeException('Token Google Calendar telah kedaluwarsa. Hubungkan kembali akun Calendar.');
        }

        $tokens = app(GoogleCalendarOAuthService::class)->refreshAccessToken($account->refresh_token);
        $accessToken = $tokens['access_token'] ?? null;

        if (! is_string($accessToken) || $accessToken === '') {
            throw new RuntimeException('Google tidak mengembalikan token akses baru.');
        }

        $account->forceFill([
            'access_token' => $accessToken,
            'refresh_token' => $tokens['refresh_token'] ?? $account->refresh_token,
            'token_expires_at' => now()->addSeconds((int) ($tokens['expires_in'] ?? 3600)),
            'status_koneksi' => 'Terhubung',
        ])->save();

        return $accessToken;
    }
}
