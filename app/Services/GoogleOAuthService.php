<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleOAuthService
{
    /**
     * Membuat URL autentikasi Google.
     * Login hanya menggunakan scope identitas dasar.
     */
    public function authorizationUrl(string $state): string
    {
        $this->ensureConfigured();

        $parameters = [
            'client_id' => config('services.google.client_id'),

            'redirect_uri' => $this->redirectUri(),

            'response_type' => 'code',

            'scope' => implode(' ', [
                'openid',
                'email',
                'profile',
            ]),

            'access_type' => 'online',

            'prompt' => 'select_account',

            'include_granted_scopes' => 'false',

            'state' => $state,
        ];

        return 'https://accounts.google.com/o/oauth2/v2/auth?'
            .http_build_query($parameters);
    }

    /**
     * Menukar authorization code menjadi access token.
     *
     * @return array<string, mixed>
     */
    public function exchangeCode(string $code): array
    {
        $this->ensureConfigured();

        return Http::asForm()
            ->timeout(15)
            ->post('https://oauth2.googleapis.com/token', [
                'code' => $code,

                'client_id' => config('services.google.client_id'),

                'client_secret' => config('services.google.client_secret'),

                'redirect_uri' => $this->redirectUri(),

                'grant_type' => 'authorization_code',
            ])
            ->throw()
            ->json();
    }

    /**
     * Mengambil informasi identitas pengguna Google.
     *
     * @return array<string, mixed>
     */
    public function userInfo(string $accessToken): array
    {
        return Http::withToken($accessToken)
            ->timeout(15)
            ->get('https://openidconnect.googleapis.com/v1/userinfo')
            ->throw()
            ->json();
    }

    /**
     * Memperbarui access token.
     *
     * Digunakan untuk integrasi Google API terpisah.
     *
     * @return array<string, mixed>
     */
    public function refreshAccessToken(string $refreshToken): array
    {
        $this->ensureConfigured();

        return Http::asForm()
            ->timeout(15)
            ->post('https://oauth2.googleapis.com/token', [
                'client_id' => config('services.google.client_id'),

                'client_secret' => config('services.google.client_secret'),

                'refresh_token' => $refreshToken,

                'grant_type' => 'refresh_token',
            ])
            ->throw()
            ->json();
    }

    /**
     * Memeriksa konfigurasi Google OAuth.
     */
    private function ensureConfigured(): void
    {
        if (
            ! filled(config('services.google.client_id')) ||
            ! filled(config('services.google.client_secret'))
        ) {

            throw new RuntimeException(
                'Google OAuth belum dikonfigurasi. Isi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET.'
            );
        }
    }

    /**
     * Mengambil alamat callback Google.
     */
    private function redirectUri(): string
    {
        $redirectUri = config('services.google.redirect');

        return is_string($redirectUri) && $redirectUri !== ''
            ? $redirectUri
            : route('google.callback');
    }
}
