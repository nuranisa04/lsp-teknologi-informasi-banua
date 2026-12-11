<?php

namespace Tests\Feature;

use App\Models\Mitra;
use App\Models\PicMitra;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class GooglePasswordSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_time_google_user_must_create_app_password_and_can_then_login_directly(): void
    {
        $mitra = $this->createMitra();
        $this->createPic($mitra, 'pic.google@example.test');
        $this->prepareGoogleLogin('pic.google@example.test', 'google-first-123');

        $this->requestGoogleCallback()
            ->assertRedirect(route('google.password.setup'));

        $this->assertGuest();

        $user = User::query()->where('email', 'pic.google@example.test')->firstOrFail();
        $this->assertNull($user->password_set_at);

        $this->get(route('google.password.setup'))
            ->assertOk()
            ->assertSee('Buat Password Aplikasi')
            ->assertSee('pic.google@example.test');

        $this->from(route('google.password.setup'))
            ->post(route('google.password.store'), [
                'password' => 'short',
                'password_confirmation' => 'mismatch',
            ])
            ->assertRedirect(route('google.password.setup'))
            ->assertSessionHasErrors('password');

        $this->assertGuest();

        $this->post(route('google.password.store'), [
            'password' => 'MySecretPass123!',
            'password_confirmation' => 'MySecretPass123!',
        ])->assertRedirect(route('crm.partner'));

        $this->assertAuthenticatedAs($user->fresh());
        $this->assertNotNull($user->fresh()->password_set_at);
        $this->assertTrue(Hash::check('MySecretPass123!', $user->fresh()->password));

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login.process'), [
            'email' => 'pic.google@example.test',
            'password' => 'MySecretPass123!',
        ])->assertRedirect(route('crm.partner'));

        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_returning_google_user_with_app_password_skips_password_setup(): void
    {
        $mitra = $this->createMitra();
        $this->createPic($mitra, 'returning@example.test');
        $role = Role::query()->firstOrCreate(['nama_role' => 'PIC Mitra']);

        $user = User::query()->create([
            'id_role' => $role->id_role,
            'nama' => 'Returning PIC',
            'email' => 'returning@example.test',
            'password' => Hash::make('ExistingPass123!'),
            'status' => 'aktif',
        ]);
        $user->forceFill(['password_set_at' => now()])->save();

        $this->prepareGoogleLogin('returning@example.test', 'google-returning-123');

        $this->requestGoogleCallback()
            ->assertRedirect(route('crm.partner'));

        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_admin_created_without_password_is_prompted_once_on_google_login(): void
    {
        $adminRole = Role::query()->firstOrCreate(['nama_role' => 'Admin LSP']);
        $admin = User::query()->create([
            'id_role' => $adminRole->id_role,
            'nama' => 'Admin Baru',
            'email' => 'admin.baru@example.test',
            'password' => Hash::make(Str::random(64)),
            'status' => 'aktif',
        ]);

        $this->prepareGoogleLogin('admin.baru@example.test', 'google-admin-new-123');

        $this->requestGoogleCallback()
            ->assertRedirect(route('google.password.setup'));

        $this->assertGuest();

        $this->post(route('google.password.store'), [
            'password' => 'AdminPass123!',
            'password_confirmation' => 'AdminPass123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin->fresh());
        $this->assertNotNull($admin->fresh()->password_set_at);
    }

    public function test_password_setup_routes_require_valid_google_session_and_can_be_cancelled(): void
    {
        $this->get(route('google.password.setup'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->post(route('google.password.store'), [
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $mitra = $this->createMitra();
        $this->createPic($mitra, 'cancel@example.test');
        $this->prepareGoogleLogin('cancel@example.test', 'google-cancel-123');

        $this->requestGoogleCallback()
            ->assertRedirect(route('google.password.setup'));

        $this->post(route('google.password.cancel'))
            ->assertRedirect(route('login'));

        $this->get(route('google.password.setup'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
    }

    public function test_pic_mitra_can_set_and_update_password_from_profile_page(): void
    {
        $role = Role::query()->firstOrCreate(['nama_role' => 'PIC Mitra']);
        $mitra = $this->createMitra();
        $this->createPic($mitra, 'partner.profile@example.test');

        $partner = User::query()->create([
            'id_role' => $role->id_role,
            'nama' => 'Partner Profile',
            'email' => 'partner.profile@example.test',
            'password' => Hash::make(Str::random(64)),
            'status' => 'aktif',
        ]);

        $this->actingAs($partner)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Atur Password')
            ->assertDontSee('name="current_password"', false);

        $this->actingAs($partner)
            ->put(route('profile.password.update'), [
                'password_baru' => 'InitialPartner123!',
                'password_baru_confirmation' => 'InitialPartner123!',
            ])
            ->assertRedirect(route('profile.show'));

        $partner->refresh();
        $this->assertNotNull($partner->password_set_at);
        $this->assertTrue(Hash::check('InitialPartner123!', $partner->password));

        $this->actingAs($partner)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Ubah Password')
            ->assertSee('name="current_password"', false);

        $this->actingAs($partner)
            ->put(route('profile.password.update'), [
                'current_password' => 'InitialPartner123!',
                'password_baru' => 'UpdatedPartner123!',
                'password_baru_confirmation' => 'UpdatedPartner123!',
            ])
            ->assertRedirect(route('profile.show'));

        $this->post(route('logout'));

        $this->post(route('login.process'), [
            'email' => 'partner.profile@example.test',
            'password' => 'UpdatedPartner123!',
        ])->assertRedirect(route('crm.partner'));
    }

    public function test_existing_password_login_marks_password_set_at_automatically(): void
    {
        $adminRole = Role::query()->firstOrCreate(['nama_role' => 'Admin LSP']);
        $admin = User::query()->create([
            'id_role' => $adminRole->id_role,
            'nama' => 'Admin Lama',
            'email' => 'admin.lama@example.test',
            'password' => Hash::make('LegacyPassword123!'),
            'status' => 'aktif',
        ]);

        $this->assertNull($admin->password_set_at);

        $this->post(route('login.process'), [
            'email' => 'admin.lama@example.test',
            'password' => 'LegacyPassword123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertNotNull($admin->fresh()->password_set_at);
    }

    private function prepareGoogleLogin(string $email, string $googleId): void
    {
        config([
            'services.google.client_id' => 'test-google-client',
            'services.google.client_secret' => 'test-google-secret',
            'services.google.redirect' => 'http://127.0.0.1:8000/auth/google/callback',
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'test-google-access-token',
                'expires_in' => 3600,
                'scope' => 'openid email profile',
            ]),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => $googleId,
                'email' => $email,
                'email_verified' => true,
                'name' => 'Pengguna Tes',
            ]),
        ]);
    }

    private function requestGoogleCallback(): TestResponse
    {
        $state = 'test-google-state';

        return $this->withSession(['google_oauth_state' => $state])
            ->get(route('google.callback', [
                'state' => $state,
                'code' => 'test-authorization-code',
            ]));
    }

    private function createMitra(): Mitra
    {
        return Mitra::query()->create([
            'nama_mitra' => 'Contoh Mitra',
            'bidang_usaha' => 'Teknologi Informasi',
            'alamat' => 'Banjarmasin',
            'website' => null,
            'email' => 'mitra@example.test',
            'no_telepon' => '0511000000',
            'sumber_data' => 'Pengujian',
            'status' => 'Calon',
        ]);
    }

    private function createPic(Mitra $mitra, string $email): PicMitra
    {
        return PicMitra::query()->create([
            'id_mitra' => $mitra->id_mitra,
            'nama_pic' => 'PIC Contoh',
            'jabatan' => 'Manajer',
            'email' => $email,
            'no_whatsapp' => '081234567890',
            'status' => 'Aktif',
        ]);
    }
}
