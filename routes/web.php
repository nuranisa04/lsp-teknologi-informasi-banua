<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CrmController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\GoogleCalendarController;
use App\Http\Controllers\MitraController;
use App\Http\Controllers\PicMitraController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\RestrictPartnerFromLegacySystem;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ROUTE UNTUK PENGUNJUNG / BELUM LOGIN
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    Route::get(
        '/',
        [AuthController::class, 'showLogin']
    )->name('login');

    Route::get(
        '/login',
        [AuthController::class, 'showLogin']
    )->name('login.page');

    Route::post(
        '/login',
        [AuthController::class, 'login']
    )->name('login.process');

    Route::get('/lupa-kata-sandi', [ForgotPasswordController::class, 'showRequestForm'])->name('password.request');
    Route::post('/lupa-kata-sandi', [ForgotPasswordController::class, 'sendCode'])->name('password.email');
    Route::get('/lupa-kata-sandi/verifikasi', [ForgotPasswordController::class, 'showVerifyForm'])->name('password.verify.form');
    Route::post('/lupa-kata-sandi/verifikasi', [ForgotPasswordController::class, 'verifyCode'])->name('password.verify');
    Route::post('/lupa-kata-sandi/kirim-ulang', [ForgotPasswordController::class, 'resendCode'])->name('password.resend');
    Route::get('/lupa-kata-sandi/reset', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset.form');
    Route::post('/lupa-kata-sandi/reset', [ForgotPasswordController::class, 'resetPassword'])->name('password.reset.update');

    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
    Route::get('/auth/google/password', [GoogleAuthController::class, 'showPasswordSetup'])->name('google.password.setup');
    Route::post('/auth/google/password', [GoogleAuthController::class, 'storePasswordSetup'])->name('google.password.store');
    Route::post('/auth/google/password/cancel', [GoogleAuthController::class, 'cancelPasswordSetup'])->name('google.password.cancel');

});

/*
|--------------------------------------------------------------------------
| ROUTE UNTUK USER YANG SUDAH LOGIN
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::get('/google-calendar/connect', [GoogleCalendarController::class, 'connect'])
        ->name('google-calendar.connect');
    Route::get('/google-calendar/callback', [GoogleCalendarController::class, 'callback'])
        ->name('google-calendar.callback');
    Route::post('/google-calendar/disconnect', [GoogleCalendarController::class, 'disconnect'])
        ->name('google-calendar.disconnect');

    Route::get(
        '/profile',
        [ProfileController::class, 'show']
    )->name('profile.show');

    Route::put(
        '/profile',
        [ProfileController::class, 'update']
    )->name('profile.update');

    Route::put(
        '/profile/password',
        [ProfileController::class, 'updatePassword']
    )->name('profile.password.update');

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/dashboard',
        [DashboardController::class, 'index']
    )->middleware(RestrictPartnerFromLegacySystem::class)->name('dashboard');

    Route::prefix('crm')->name('crm.')->group(function () {
        Route::get('/', [CrmController::class, 'dashboard'])->name('dashboard');
        Route::get('/mitra/dashboard', [CrmController::class, 'partnerDashboard'])->name('partner.dashboard');
        Route::get('/mitra', [CrmController::class, 'partnerPortal'])->name('partner');

        Route::get('/interaksi', [CrmController::class, 'interactions'])->name('interactions');
        Route::get('/interaksi/tambah', [CrmController::class, 'createInteraction'])->name('interactions.create');
        Route::post('/interaksi', [CrmController::class, 'storeInteraction'])->name('interactions.store');
        Route::get('/interaksi/{interaction}/edit', [CrmController::class, 'editInteraction'])->whereNumber('interaction')->name('interactions.edit');
        Route::put('/interaksi/{interaction}', [CrmController::class, 'updateInteraction'])->whereNumber('interaction')->name('interactions.update');
        Route::get('/interaksi/{interaction}/hapus', [CrmController::class, 'confirmDeleteInteraction'])->whereNumber('interaction')->name('interactions.delete.confirm');
        Route::delete('/interaksi/{interaction}', [CrmController::class, 'destroyInteraction'])->whereNumber('interaction')->name('interactions.destroy');
        Route::get('/follow-up', [CrmController::class, 'followUps'])->name('follow-ups');
        Route::get('/follow-up/tambah', [CrmController::class, 'createFollowUp'])->name('follow-ups.create');
        Route::post('/follow-up', [CrmController::class, 'storeFollowUp'])->name('follow-ups.store');
        Route::get('/follow-up/{followUp}/edit', [CrmController::class, 'editFollowUp'])->whereNumber('followUp')->name('follow-ups.edit');
        Route::put('/follow-up/{followUp}', [CrmController::class, 'updateFollowUp'])->whereNumber('followUp')->name('follow-ups.update');
        Route::get('/follow-up/{followUp}/hapus', [CrmController::class, 'confirmDeleteFollowUp'])->whereNumber('followUp')->name('follow-ups.delete.confirm');
        Route::delete('/follow-up/{followUp}', [CrmController::class, 'destroyFollowUp'])->whereNumber('followUp')->name('follow-ups.destroy');
        Route::post('/follow-up/{followUp}/selesai', [CrmController::class, 'completeFollowUp'])->name('follow-ups.complete');
        Route::post('/follow-up/{followUp}/batal', [CrmController::class, 'cancelFollowUp'])->name('follow-ups.cancel');
        Route::get('/whatsapp', [CrmController::class, 'whatsapp'])->name('whatsapp');
        Route::post('/whatsapp', [CrmController::class, 'sendWhatsapp'])->name('whatsapp.send');
        Route::get('/whatsapp/{logId}/hapus', [CrmController::class, 'confirmDeleteWhatsapp'])->whereNumber('logId')->name('whatsapp.delete.confirm');
        Route::delete('/whatsapp/{logId}', [CrmController::class, 'destroyWhatsapp'])->whereNumber('logId')->name('whatsapp.destroy');
        Route::get('/whatsapp/{logId}/dokumen', [CrmController::class, 'downloadWhatsappAttachment'])->whereNumber('logId')->name('whatsapp.attachment');
        Route::get('/meeting', [CrmController::class, 'meetings'])->name('meetings');
        Route::get('/meeting/tambah', [CrmController::class, 'createMeeting'])->name('meetings.create');
        Route::post('/meeting', [CrmController::class, 'storeMeeting'])->name('meetings.store');
        Route::post('/meeting/{meeting}/calendar', [CrmController::class, 'syncMeeting'])->name('meetings.sync');
        Route::get('/meeting/{meeting}/edit', [CrmController::class, 'editMeeting'])->name('meetings.edit');
        Route::put('/meeting/{meeting}', [CrmController::class, 'updateMeeting'])->name('meetings.update');
        Route::get('/meeting/{meeting}/hapus', [CrmController::class, 'confirmDeleteMeeting'])->name('meetings.delete.confirm');
        Route::delete('/meeting/{meeting}', [CrmController::class, 'deleteMeeting'])->name('meetings.delete');
        Route::put('/meeting/{meeting}/hasil', [CrmController::class, 'recordMeetingResult'])->name('meetings.result');
        Route::get('/mou', [CrmController::class, 'mous'])->name('mou.index');
        Route::get('/mou/tambah', [CrmController::class, 'createMou'])->name('mou.create');
        Route::post('/mou', [CrmController::class, 'storeMou'])->name('mou.store');
        Route::get('/mou/{mouId}', [CrmController::class, 'showMou'])->whereNumber('mouId')->name('mou.show');
        Route::get('/mou/{mouId}/edit', [CrmController::class, 'editMou'])->whereNumber('mouId')->name('mou.edit');
        Route::put('/mou/{mouId}', [CrmController::class, 'updateMou'])->whereNumber('mouId')->name('mou.update');
        Route::get('/mou/{mouId}/hapus', [CrmController::class, 'confirmDeleteMou'])->whereNumber('mouId')->name('mou.delete.confirm');
        Route::delete('/mou/{mouId}', [CrmController::class, 'destroyMou'])->whereNumber('mouId')->name('mou.destroy');
        Route::get('/kerja-sama', [CrmController::class, 'partnerships'])->name('partnerships');
        Route::post('/kerja-sama', [CrmController::class, 'storePartnership'])->name('partnerships.store');
        Route::post('/kerja-sama/{application}/keputusan', [CrmController::class, 'decidePartnership'])->name('partnerships.decide');
        Route::put('/mou/{mouId}/status', [CrmController::class, 'updateMouStatus'])->whereNumber('mouId')->name('mou.status');
        Route::get('/mou/{mouId}/file', [CrmController::class, 'downloadMou'])->whereNumber('mouId')->name('mou.download');
        Route::post('/status', [CrmController::class, 'updateStatus'])->name('status.update');
        Route::get('/notifikasi', [CrmController::class, 'notifications'])->name('notifications');
        Route::get('/notifikasi/{notification}/buka', [CrmController::class, 'openNotification'])->name('notifications.open');
        Route::post('/notifikasi/{notification}/baca', [CrmController::class, 'markNotificationRead'])->name('notifications.read');
    });

    /*
    |--------------------------------------------------------------------------
    | DATA MITRA
    |--------------------------------------------------------------------------
    */

    Route::middleware(RestrictPartnerFromLegacySystem::class)->group(function () {

        Route::get(
            '/mitra',
            [MitraController::class, 'index']
        )->name('mitra.index');

        Route::get(
            '/mitra/export',
            [MitraController::class, 'export']
        )->name('mitra.export');

        Route::get(
            '/mitra/create',
            [MitraController::class, 'create']
        )->name('mitra.create');

        Route::post(
            '/mitra',
            [MitraController::class, 'store']
        )->name('mitra.store');

        Route::get(
            '/mitra/suggestions',
            [MitraController::class, 'suggestions']
        )->name('mitra.suggestions');

        Route::get(
            '/mitra/{mitra}',
            [MitraController::class, 'show']
        )
            ->whereNumber('mitra')
            ->name('mitra.show');

        Route::get(
            '/mitra/{mitra}/edit',
            [MitraController::class, 'edit']
        )
            ->whereNumber('mitra')
            ->name('mitra.edit');

        Route::put(
            '/mitra/{mitra}',
            [MitraController::class, 'update']
        )
            ->whereNumber('mitra')
            ->name('mitra.update');

        Route::get(
            '/mitra/{mitra}/hapus',
            [MitraController::class, 'confirmDelete']
        )
            ->whereNumber('mitra')
            ->name('mitra.delete.confirm');

        Route::delete(
            '/mitra/{mitra}',
            [MitraController::class, 'destroy']
        )
            ->whereNumber('mitra')
            ->name('mitra.destroy');

        /*
        |--------------------------------------------------------------------------
        | DATA PIC
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/pic',
            [PicMitraController::class, 'index']
        )->name('pic.index');

        Route::get(
            '/pic/create',
            [PicMitraController::class, 'create']
        )->name('pic.create');

        Route::post(
            '/pic',
            [PicMitraController::class, 'store']
        )->name('pic.store');

        Route::get(
            '/pic/{pic}/edit',
            [PicMitraController::class, 'edit']
        )
            ->whereNumber('pic')
            ->name('pic.edit');

        Route::put(
            '/pic/{pic}',
            [PicMitraController::class, 'update']
        )
            ->whereNumber('pic')
            ->name('pic.update');

        Route::get(
            '/pic/{pic}/hapus',
            [PicMitraController::class, 'confirmDelete']
        )
            ->whereNumber('pic')
            ->name('pic.delete.confirm');

        Route::delete(
            '/pic/{pic}',
            [PicMitraController::class, 'destroy']
        )
            ->whereNumber('pic')
            ->name('pic.destroy');

        /*
        |--------------------------------------------------------------------------
        | DATA PENGGUNA
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/users',
            [UserController::class, 'index']
        )->name('users.index');

        Route::get(
            '/users/create',
            [UserController::class, 'create']
        )->name('users.create');

        Route::post(
            '/users',
            [UserController::class, 'store']
        )->name('users.store');

        Route::get(
            '/users/{user}/edit',
            [UserController::class, 'edit']
        )
            ->whereNumber('user')
            ->name('users.edit');

        Route::put(
            '/users/{user}',
            [UserController::class, 'update']
        )
            ->whereNumber('user')
            ->name('users.update');

        Route::get(
            '/users/{user}/hapus',
            [UserController::class, 'confirmDelete']
        )
            ->whereNumber('user')
            ->name('users.delete.confirm');

        Route::delete(
            '/users/{user}',
            [UserController::class, 'destroy']
        )
            ->whereNumber('user')
            ->name('users.destroy');

    });

    /*
    |--------------------------------------------------------------------------
    | LOGOUT
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/logout',
        [AuthController::class, 'logout']
    )->name('logout');

});
