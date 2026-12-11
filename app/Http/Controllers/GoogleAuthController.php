<?php

namespace App\Http\Controllers;

use App\Models\GoogleAccount;
use App\Models\PicMitra;
use App\Models\Role;
use App\Models\User;
use App\Services\GoogleOAuthService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\RedirectResponse;

class GoogleAuthController extends Controller
{
    private const PASSWORD_SETUP_SESSION_KEY = 'google_password_setup';

    private const PASSWORD_SETUP_TTL_SECONDS = 900;

    /**
     * Mengarahkan pengguna ke halaman login Google.
     */
    public function redirect(
        Request $request,
        GoogleOAuthService $googleOAuth
    ): RedirectResponse {
        $request->session()->forget(self::PASSWORD_SETUP_SESSION_KEY);
        $state = Str::random(64);

        $request->session()->put('google_oauth_state', $state);

        try {
            $authorizationUrl = $googleOAuth->authorizationUrl($state);

            return redirect()->away($authorizationUrl);

        } catch (RuntimeException $exception) {

            $request->session()->forget('google_oauth_state');

            return redirect()
                ->route('login')
                ->withErrors([
                    'google' => $exception->getMessage(),
                ]);
        }
    }

    /**
     * Memproses callback dari Google.
     */
    public function callback(
        Request $request,
        GoogleOAuthService $googleOAuth
    ): RedirectResponse {

        $expectedState = $request->session()->pull('google_oauth_state');

        // Memeriksa apakah login dibatalkan Google.
        if ($request->filled('error')) {

            return redirect()
                ->route('login')
                ->withErrors([
                    'google' => 'Login Google dibatalkan atau tidak diizinkan.',
                ]);
        }

        // Memvalidasi OAuth State.
        if (
            ! is_string($expectedState) ||
            ! is_string($request->query('state')) ||
            ! hash_equals($expectedState, $request->query('state'))
        ) {

            return redirect()
                ->route('login')
                ->withErrors([
                    'google' => 'Sesi OAuth tidak valid. Silakan login kembali.',
                ]);
        }

        $code = $request->query('code');

        if (! is_string($code) || $code === '') {

            return redirect()
                ->route('login')
                ->withErrors([
                    'google' => 'Kode autentikasi Google tidak tersedia.',
                ]);
        }

        try {

            // Menukar authorization code menjadi access token.
            $tokens = $googleOAuth->exchangeCode($code);

            $accessToken = $tokens['access_token'] ?? null;

            if (! is_string($accessToken) || $accessToken === '') {
                throw new RuntimeException(
                    'Google tidak memberikan token akses.'
                );
            }

            // Mengambil identitas pengguna Google.
            $identity = $googleOAuth->userInfo($accessToken);

            $googleId = $identity['sub'] ?? null;
            $email = $identity['email'] ?? null;
            $emailVerified = $identity['email_verified'] ?? false;

            if (
                ! is_string($googleId) ||
                ! is_string($email) ||
                $emailVerified !== true
            ) {
                throw new RuntimeException(
                    'Akun Google harus memiliki email terverifikasi.'
                );
            }

            // Memproses data pengguna dalam transaksi database.
            $user = DB::transaction(function () use (
                $identity,
                $tokens,
                $accessToken,
                $googleId,
                $email
            ): User {
                $googleAccount = GoogleAccount::query()
                    ->where('google_id', $googleId)
                    ->first();

                $user = $googleAccount?->user;

                if ($user === null) {
                    $user = User::query()
                        ->whereRaw(
                            'LOWER(email) = ?',
                            [mb_strtolower($email)]
                        )
                        ->first();
                }

                if ($user === null) {
                    $pic = $this->activePicForEmail($email);
                    $role = Role::query()->firstOrCreate([
                        'nama_role' => 'PIC Mitra',
                    ]);

                    $user = User::query()->create([
                        'id_role' => $role->id_role,
                        'nama' => $identity['name'] ?? $pic->nama_pic,
                        'email' => $email,
                        'password' => Hash::make(Str::random(64)),
                        'status' => 'aktif',
                    ]);
                }

                $roleName = $user->role?->nama_role;

                if ($user->status !== 'aktif') {
                    throw new RuntimeException(
                        'Akun pengguna tidak aktif.'
                    );
                }

                if ($roleName === 'PIC Mitra') {
                    $this->activePicForEmail($email);
                }

                if (
                    filled($identity['name'] ?? null) &&
                    $user->nama === Str::before($user->email, '@')
                ) {
                    $user->update(['nama' => $identity['name']]);
                }

                $existingAccount = GoogleAccount::query()
                    ->where('id_user', $user->id_user)
                    ->first();

                if ($existingAccount !== null && $existingAccount->google_id !== $googleId) {
                    throw new RuntimeException(
                        'Pengguna sudah terhubung ke akun Google lain.'
                    );
                }

                GoogleAccount::query()->updateOrCreate(
                    [
                        'id_user' => $user->id_user,
                    ],
                    [
                        'google_id' => $googleId,
                        'email_google' => $email,
                        'access_token' => $accessToken,

                        'refresh_token' => $tokens['refresh_token']
                            ?? $existingAccount?->refresh_token,

                        'token_expires_at' => now()->addSeconds(
                            (int) ($tokens['expires_in'] ?? 3600)
                        ),

                        'scope' => $tokens['scope'] ?? null,
                        'status_koneksi' => 'Terhubung',
                    ]
                );

                return $user;
            });

            $user->load('role');

            if (! $user->hasAppPassword()) {
                $request->session()->put(self::PASSWORD_SETUP_SESSION_KEY, [
                    'user_id' => $user->id_user,
                    'expires_at' => now()->addSeconds(self::PASSWORD_SETUP_TTL_SECONDS)->timestamp,
                ]);

                return redirect()->route('google.password.setup');
            }

            return $this->completeLogin($request, $user);

        } catch (
            RequestException|
            ConnectionException|
            RuntimeException $exception
        ) {

            return redirect()
                ->route('login')
                ->withErrors([
                    'google' => $exception->getMessage(),
                ]);
        }
    }

    /**
     * Menampilkan form pengaturan password akun setelah verifikasi Google pertama kali.
     */
    public function showPasswordSetup(Request $request): View|RedirectResponse
    {
        try {
            $user = $this->resolvePendingPasswordSetupUser($request);
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('login')
                ->withErrors([
                    'google' => $exception->getMessage(),
                ]);
        }

        return view('auth.google-password-setup', compact('user'));
    }

    /**
     * Menyimpan password aplikasi untuk pengguna Google dan menyelesaikan proses login.
     */
    public function storePasswordSetup(Request $request): RedirectResponse
    {
        try {
            $user = $this->resolvePendingPasswordSetupUser($request);
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('login')
                ->withErrors([
                    'google' => $exception->getMessage(),
                ]);
        }

        $data = $request->validate([
            'password' => [
                'required',
                'string',
                Password::min(8),
                'confirmed',
            ],
        ], [
            'password.required' => 'Password akun wajib diisi.',
            'password.min' => 'Password akun minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'password_set_at' => now(),
        ])->save();

        $request->session()->forget(self::PASSWORD_SETUP_SESSION_KEY);

        return $this->completeLogin(
            $request,
            $user,
            'Password akun berhasil dibuat. Selanjutnya Anda dapat masuk langsung menggunakan email dan password tersebut.'
        );
    }

    /**
     * Membatalkan proses pengaturan password Google dan kembali ke halaman login.
     */
    public function cancelPasswordSetup(Request $request): RedirectResponse
    {
        $request->session()->forget(self::PASSWORD_SETUP_SESSION_KEY);

        return redirect()->route('login');
    }

    private function resolvePendingPasswordSetupUser(Request $request): User
    {
        $setup = $request->session()->get(self::PASSWORD_SETUP_SESSION_KEY);

        if (
            ! is_array($setup)
            || ! isset($setup['user_id'], $setup['expires_at'])
            || (int) $setup['expires_at'] < now()->timestamp
        ) {
            $request->session()->forget(self::PASSWORD_SETUP_SESSION_KEY);

            throw new RuntimeException(
                'Sesi pengaturan password Google tidak valid atau telah berakhir. Silakan masuk kembali dengan Google.'
            );
        }

        $user = User::with('role')->find((int) $setup['user_id']);

        if (! $user instanceof User || $user->status !== 'aktif') {
            $request->session()->forget(self::PASSWORD_SETUP_SESSION_KEY);

            throw new RuntimeException('Akun pengguna tidak ditemukan atau tidak aktif.');
        }

        if ($user->hasAppPassword()) {
            $request->session()->forget(self::PASSWORD_SETUP_SESSION_KEY);

            throw new RuntimeException('Password akun sudah diatur. Silakan masuk melalui halaman login.');
        }

        if ($user->role?->nama_role === 'PIC Mitra') {
            $this->activePicForEmail($user->email);
        }

        return $user;
    }

    private function completeLogin(
        Request $request,
        User $user,
        ?string $statusMessage = null
    ): RedirectResponse {
        Auth::login($user);

        $request->session()->regenerate();

        $route = $user->role?->nama_role === 'PIC Mitra'
            ? 'crm.partner.dashboard'
            : 'dashboard';

        $redirect = redirect()->route($route);

        if ($statusMessage !== null) {
            $redirect->with('success', $statusMessage);
        }

        return $redirect;
    }

    private function activePicForEmail(string $email): PicMitra
    {
        $pics = PicMitra::query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])
            ->where('status', 'Aktif')
            ->get();

        if ($pics->count() !== 1) {
            throw new RuntimeException(
                'Email Google harus cocok dengan tepat satu PIC aktif yang terdaftar.'
            );
        }

        $pic = $pics->first();
        if (! $pic instanceof PicMitra) {
            throw new RuntimeException('Data PIC mitra tidak ditemukan.');
        }

        return $pic;
    }
}
