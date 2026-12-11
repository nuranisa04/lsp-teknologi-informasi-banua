<?php

namespace App\Http\Controllers;

use App\Models\PicMitra;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\RedirectResponse;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $email = mb_strtolower(trim($credentials['email']));
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if ($user && Auth::attempt([
            'email' => $user->email,
            'password' => $credentials['password'],
            'status' => 'aktif',
        ])) {

            if ($user->role?->nama_role === 'PIC Mitra') {
                $activePicCount = PicMitra::query()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->where('status', 'Aktif')
                    ->count();

                if ($activePicCount !== 1) {
                    Auth::logout();

                    return back()->withErrors([
                        'email' => 'Akun PIC Mitra harus terhubung dengan tepat satu PIC aktif di data mitra.',
                    ]);
                }
            }

            if (! $user->hasAppPassword()) {
                $user->forceFill([
                    'password_set_at' => now(),
                ])->save();
            }

            $request->session()->regenerate();

            $route = Auth::user()?->role?->nama_role === 'PIC Mitra'
                ? 'crm.partner.dashboard'
                : 'dashboard';

            return redirect()->route($route);
        }

        return back()
            ->withErrors([
                'email' => 'Email atau password salah.',
            ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
