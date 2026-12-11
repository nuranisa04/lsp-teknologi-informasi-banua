<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetCodeMail;
use App\Models\PasswordResetCode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Throwable;

class ForgotPasswordController extends Controller
{
    private const FLOW_SESSION_KEY = 'password_reset_flow';

    private const VERIFIED_SESSION_KEY = 'password_reset_verified';

    private const CODE_EXPIRY_MINUTES = 10;

    private const RESEND_COOLDOWN_SECONDS = 60;

    private const MAX_VERIFY_ATTEMPTS = 5;

    /**
     * Menampilkan halaman permintaan reset password.
     */
    public function showRequestForm(Request $request): View
    {
        $request->session()->forget([self::FLOW_SESSION_KEY, self::VERIFIED_SESSION_KEY]);

        return view('auth.forgot-password');
    }

    /**
     * Mengirim kode verifikasi 6 digit ke email pengguna.
     */
    public function sendCode(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = mb_strtolower(trim($data['email']));
        $user = $this->findActiveUserByEmail($email);

        if (! $user instanceof User) {
            return back()
                ->withInput(['email' => $data['email']])
                ->withErrors([
                    'email' => 'Email tidak terdaftar atau akun sedang tidak aktif.',
                ]);
        }

        $remainingCooldown = $this->remainingCooldownSeconds($email);

        if ($remainingCooldown > 0) {
            return back()
                ->withInput(['email' => $data['email']])
                ->withErrors([
                    'email' => "Kode verifikasi baru saja dikirim. Silakan tunggu {$remainingCooldown} detik sebelum meminta kode lagi.",
                ]);
        }

        if (! $this->issueAndSendResetCode($user)) {
            return back()
                ->withInput(['email' => $data['email']])
                ->withErrors([
                    'email' => 'Gagal mengirim email kode verifikasi. Periksa konfigurasi email aplikasi.',
                ]);
        }

        $request->session()->put(self::FLOW_SESSION_KEY, [
            'email' => $email,
        ]);
        $request->session()->forget(self::VERIFIED_SESSION_KEY);

        return redirect()
            ->route('password.verify.form')
            ->with('success', 'Kode verifikasi 6 digit telah dikirim ke email Anda.');
    }

    /**
     * Menampilkan halaman input kode verifikasi email.
     */
    public function showVerifyForm(Request $request): View|RedirectResponse
    {
        $email = $this->pendingFlowEmail($request);

        if ($email === null) {
            return redirect()
                ->route('password.request')
                ->withErrors([
                    'email' => 'Sesi verifikasi tidak ditemukan atau sudah kedaluwarsa. Silakan masukkan email Anda.',
                ]);
        }

        $record = $this->latestActiveCodeForEmail($email);

        if (! $record instanceof PasswordResetCode || $record->verified_at !== null) {
            $request->session()->forget(self::FLOW_SESSION_KEY);

            return redirect()
                ->route('password.request')
                ->withErrors([
                    'email' => 'Kode verifikasi sudah kedaluwarsa. Silakan minta kode baru.',
                ]);
        }

        $cooldownSeconds = $this->remainingCooldownSeconds($email);

        return view('auth.verify-reset-code', [
            'email' => $email,
            'cooldownSeconds' => $cooldownSeconds,
            'expiresInMinutes' => self::CODE_EXPIRY_MINUTES,
        ]);
    }

    /**
     * Memverifikasi kode 6 digit yang dimasukkan pengguna.
     */
    public function verifyCode(Request $request): RedirectResponse
    {
        $email = $this->pendingFlowEmail($request);

        if ($email === null) {
            return redirect()
                ->route('password.request')
                ->withErrors([
                    'email' => 'Sesi verifikasi tidak ditemukan atau sudah kedaluwarsa. Silakan masukkan email Anda.',
                ]);
        }

        $data = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Kode verifikasi wajib diisi.',
            'code.digits' => 'Kode verifikasi harus berupa 6 digit angka.',
        ]);

        $record = $this->latestActiveCodeForEmail($email);

        if (! $record instanceof PasswordResetCode || $record->verified_at !== null) {
            $request->session()->forget(self::FLOW_SESSION_KEY);

            return redirect()
                ->route('password.request')
                ->withErrors([
                    'email' => 'Kode verifikasi sudah kedaluwarsa. Silakan minta kode baru.',
                ]);
        }

        if ($record->attempts >= self::MAX_VERIFY_ATTEMPTS) {
            $record->delete();
            $request->session()->forget(self::FLOW_SESSION_KEY);

            return redirect()
                ->route('password.request')
                ->withErrors([
                    'email' => 'Terlalu banyak percobaan kode salah. Silakan minta kode verifikasi baru.',
                ]);
        }

        if (! Hash::check($data['code'], $record->code)) {
            $record->increment('attempts');

            if ($record->attempts >= self::MAX_VERIFY_ATTEMPTS) {
                $record->delete();
                $request->session()->forget(self::FLOW_SESSION_KEY);

                return redirect()
                    ->route('password.request')
                    ->withErrors([
                        'email' => 'Terlalu banyak percobaan kode salah. Silakan minta kode verifikasi baru.',
                    ]);
            }

            return back()->withErrors([
                'code' => 'Kode verifikasi tidak sesuai.',
            ]);
        }

        $resetToken = Str::random(64);

        $record->update([
            'verified_at' => now(),
            'reset_token' => Hash::make($resetToken),
        ]);

        $request->session()->put(self::VERIFIED_SESSION_KEY, [
            'email' => $email,
            'token' => $resetToken,
        ]);
        $request->session()->forget(self::FLOW_SESSION_KEY);

        return redirect()->route('password.reset.form');
    }

    /**
     * Mengirim ulang kode verifikasi email jika masa tunggu sudah selesai.
     */
    public function resendCode(Request $request): RedirectResponse
    {
        $email = $this->pendingFlowEmail($request);

        if ($email === null) {
            return redirect()
                ->route('password.request')
                ->withErrors([
                    'email' => 'Sesi verifikasi tidak ditemukan. Silakan masukkan email Anda kembali.',
                ]);
        }

        $user = $this->findActiveUserByEmail($email);

        if (! $user instanceof User) {
            $request->session()->forget(self::FLOW_SESSION_KEY);

            return redirect()
                ->route('password.request')
                ->withErrors([
                    'email' => 'Akun pengguna tidak ditemukan atau tidak aktif.',
                ]);
        }

        $remainingCooldown = $this->remainingCooldownSeconds($email);

        if ($remainingCooldown > 0) {
            return back()->withErrors([
                'code' => "Silakan tunggu {$remainingCooldown} detik sebelum mengirim ulang kode.",
            ]);
        }

        if (! $this->issueAndSendResetCode($user)) {
            return back()->withErrors([
                'code' => 'Gagal mengirim ulang kode verifikasi. Periksa konfigurasi email aplikasi.',
            ]);
        }

        return redirect()
            ->route('password.verify.form')
            ->with('success', 'Kode verifikasi baru telah dikirim ke email Anda.');
    }

    /**
     * Menampilkan form pembuatan password baru setelah kode terverifikasi.
     */
    public function showResetForm(Request $request): View|RedirectResponse
    {
        $verified = $this->resolveVerifiedSession($request);

        if ($verified === null) {
            return redirect()
                ->route('password.request')
                ->withErrors([
                    'email' => 'Sesi reset password tidak valid atau sudah berakhir. Silakan ulangi proses lupa password.',
                ]);
        }

        return view('auth.reset-password', [
            'email' => $verified['user']->email,
        ]);
    }

    /**
     * Menyimpan password baru pengguna dan menyelesaikan proses reset.
     */
    public function resetPassword(Request $request): RedirectResponse
    {
        $verified = $this->resolveVerifiedSession($request);

        if ($verified === null) {
            return redirect()
                ->route('password.request')
                ->withErrors([
                    'email' => 'Sesi reset password tidak valid atau sudah berakhir. Silakan ulangi proses lupa password.',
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
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $user = $verified['user'];

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'password_set_at' => now(),
        ])->save();

        PasswordResetCode::query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($user->email)])
            ->delete();

        $request->session()->forget([self::FLOW_SESSION_KEY, self::VERIFIED_SESSION_KEY]);

        return redirect()
            ->route('login')
            ->with('success', 'Password berhasil diperbarui. Silakan masuk menggunakan email dan password baru Anda.');
    }

    private function findActiveUserByEmail(string $email): ?User
    {
        return User::query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])
            ->where('status', 'aktif')
            ->first();
    }

    private function pendingFlowEmail(Request $request): ?string
    {
        $flow = $request->session()->get(self::FLOW_SESSION_KEY);

        if (! is_array($flow) || ! isset($flow['email']) || ! is_string($flow['email'])) {
            return null;
        }

        return mb_strtolower(trim($flow['email']));
    }

    private function latestActiveCodeForEmail(string $email): ?PasswordResetCode
    {
        $record = PasswordResetCode::query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])
            ->latest('id')
            ->first();

        if (! $record instanceof PasswordResetCode || $record->isExpired()) {
            return null;
        }

        return $record;
    }

    private function remainingCooldownSeconds(string $email): int
    {
        $latest = PasswordResetCode::query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])
            ->latest('id')
            ->first();

        if (! $latest instanceof PasswordResetCode || $latest->created_at === null) {
            return 0;
        }

        $elapsedSeconds = $latest->created_at->diffInSeconds(now());

        return max(0, self::RESEND_COOLDOWN_SECONDS - (int) $elapsedSeconds);
    }

    private function issueAndSendResetCode(User $user): bool
    {
        $normalizedEmail = mb_strtolower($user->email);
        $plainCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        PasswordResetCode::query()
            ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->delete();

        $record = PasswordResetCode::query()->create([
            'email' => $normalizedEmail,
            'code' => Hash::make($plainCode),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::CODE_EXPIRY_MINUTES),
        ]);

        try {
            Mail::to($user->email)->send(new PasswordResetCodeMail(
                userName: $user->nama,
                code: $plainCode,
                expiresInMinutes: self::CODE_EXPIRY_MINUTES,
            ));
        } catch (Throwable $exception) {
            report($exception);
            $record->delete();

            return false;
        }

        return true;
    }

    /**
     * @return array{user: User, record: PasswordResetCode}|null
     */
    private function resolveVerifiedSession(Request $request): ?array
    {
        $verified = $request->session()->get(self::VERIFIED_SESSION_KEY);

        if (
            ! is_array($verified)
            || ! isset($verified['email'], $verified['token'])
            || ! is_string($verified['email'])
            || ! is_string($verified['token'])
        ) {
            $request->session()->forget(self::VERIFIED_SESSION_KEY);

            return null;
        }

        $email = mb_strtolower(trim($verified['email']));
        $record = $this->latestActiveCodeForEmail($email);

        if (
            ! $record instanceof PasswordResetCode
            || $record->verified_at === null
            || ! is_string($record->reset_token)
            || ! Hash::check($verified['token'], $record->reset_token)
        ) {
            $request->session()->forget(self::VERIFIED_SESSION_KEY);

            return null;
        }

        $user = $this->findActiveUserByEmail($email);

        if (! $user instanceof User) {
            $request->session()->forget(self::VERIFIED_SESSION_KEY);

            return null;
        }

        return [
            'user' => $user,
            'record' => $record,
        ];
    }
}
