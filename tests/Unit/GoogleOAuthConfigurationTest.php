<?php

namespace Tests\Unit;

use App\Services\GoogleOAuthService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class GoogleOAuthConfigurationTest extends TestCase
{
    public function test_google_login_fails_clearly_when_client_credentials_are_missing(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Google OAuth belum dikonfigurasi.');

        app(GoogleOAuthService::class)->authorizationUrl('state');
    }

    public function test_google_authorization_and_token_exchange_use_the_configured_callback_url(): void
    {
        $redirectUri = 'http://127.0.0.1:8000/auth/google/callback';
        config([
            'services.google.client_id' => 'client-id',
            'services.google.client_secret' => 'client-secret',
            'services.google.redirect' => $redirectUri,
        ]);
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'access-token',
            ]),
        ]);

        $googleOAuth = app(GoogleOAuthService::class);
        $authorizationUrl = $googleOAuth->authorizationUrl('state');
        parse_str((string) parse_url($authorizationUrl, PHP_URL_QUERY), $query);

        $this->assertSame($redirectUri, $query['redirect_uri']);

        $googleOAuth->exchangeCode('authorization-code');

        Http::assertSent(fn (Request $request): bool => $request['redirect_uri'] === $redirectUri);
    }
}
