<?php

namespace Tests\Feature;

use App\Mail\PasswordResetCodeMail;
use App\Models\PasswordResetCode;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_displays_forgot_password_link(): void
    {
        $this->get(route('login.page'))
            ->assertOk()
            ->assertSee('Lupa password?')
            ->assertSee(route('password.request'), false);
    }

    public function test_forgot_password_rejects_unregistered_or_inactive_email(): void
    {
        Mail::fake();

        $role = Role::query()->firstOrCreate(['nama_role' => 'Admin LSP']);
        User::query()->create([
            'id_role' => $role->id_role,
            'nama' => 'Admin Nonaktif',
            'email' => 'inactive@example.test',
            'password' => Hash::make('OldPassword123!'),
            'status' => 'tidak aktif',
        ]);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'missing@example.test'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'inactive@example.test'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');

        Mail::assertNothingSent();
        $this->assertDatabaseCount('password_reset_codes', 0);
    }

    public function test_user_can_reset_password_via_email_verification_code_and_login(): void
    {
        Mail::fake();

        $role = Role::query()->firstOrCreate(['nama_role' => 'Admin LSP']);
        $user = User::query()->create([
            'id_role' => $role->id_role,
            'nama' => 'Admin Test',
            'email' => 'admin.reset@example.test',
            'password' => Hash::make('OldPassword123!'),
            'status' => 'aktif',
        ]);

        $this->get(route('password.request'))->assertOk();

        $this->post(route('password.email'), [
            'email' => 'admin.reset@example.test',
        ])->assertRedirect(route('password.verify.form'));

        $sentCode = null;
        Mail::assertSent(PasswordResetCodeMail::class, function (PasswordResetCodeMail $mail) use ($user, &$sentCode): bool {
            $sentCode = $mail->code;

            return $mail->hasTo($user->email) && strlen($mail->code) === 6;
        });

        $this->assertNotNull($sentCode);

        $this->get(route('password.verify.form'))
            ->assertOk()
            ->assertSee('admin.reset@example.test');

        $this->get(route('password.reset.form'))
            ->assertRedirect(route('password.request'));

        $wrongCode = $sentCode === '000000' ? '999999' : '000000';
        $this->from(route('password.verify.form'))
            ->post(route('password.verify'), ['code' => $wrongCode])
            ->assertRedirect(route('password.verify.form'))
            ->assertSessionHasErrors('code');

        $this->assertSame(1, PasswordResetCode::query()->firstOrFail()->attempts);

        $this->post(route('password.verify'), ['code' => $sentCode])
            ->assertRedirect(route('password.reset.form'));

        $this->get(route('password.reset.form'))
            ->assertOk()
            ->assertSee('admin.reset@example.test');

        $this->post(route('password.reset.update'), [
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('NewPassword123!', $user->password));
        $this->assertNotNull($user->password_set_at);
        $this->assertDatabaseCount('password_reset_codes', 0);

        $this->post(route('login.process'), [
            'email' => 'admin.reset@example.test',
            'password' => 'NewPassword123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_too_many_invalid_verification_attempts_invalidates_code(): void
    {
        Mail::fake();

        $role = Role::query()->firstOrCreate(['nama_role' => 'Admin LSP']);
        User::query()->create([
            'id_role' => $role->id_role,
            'nama' => 'Admin Attempt',
            'email' => 'attempt@example.test',
            'password' => Hash::make('OldPassword123!'),
            'status' => 'aktif',
        ]);

        $this->post(route('password.email'), [
            'email' => 'attempt@example.test',
        ])->assertRedirect(route('password.verify.form'));

        $sentCode = null;
        Mail::assertSent(PasswordResetCodeMail::class, function (PasswordResetCodeMail $mail) use (&$sentCode): bool {
            $sentCode = $mail->code;

            return true;
        });

        $wrongCode = $sentCode === '111111' ? '222222' : '111111';

        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $this->from(route('password.verify.form'))
                ->post(route('password.verify'), ['code' => $wrongCode])
                ->assertRedirect(route('password.verify.form'))
                ->assertSessionHasErrors('code');
        }

        $this->from(route('password.verify.form'))
            ->post(route('password.verify'), ['code' => $wrongCode])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('password_reset_codes', 0);
    }

    public function test_resend_code_respects_cooldown_and_issues_new_code(): void
    {
        Mail::fake();

        $role = Role::query()->firstOrCreate(['nama_role' => 'Admin LSP']);
        User::query()->create([
            'id_role' => $role->id_role,
            'nama' => 'Admin Resend',
            'email' => 'resend@example.test',
            'password' => Hash::make('OldPassword123!'),
            'status' => 'aktif',
        ]);

        $this->post(route('password.email'), [
            'email' => 'resend@example.test',
        ])->assertRedirect(route('password.verify.form'));

        $this->from(route('password.verify.form'))
            ->post(route('password.resend'))
            ->assertRedirect(route('password.verify.form'))
            ->assertSessionHasErrors('code');

        $this->travel(61)->seconds();

        $this->post(route('password.resend'))
            ->assertRedirect(route('password.verify.form'))
            ->assertSessionHas('success');

        Mail::assertSent(PasswordResetCodeMail::class, 2);
    }

    public function test_expired_verification_code_cannot_be_used(): void
    {
        Mail::fake();

        $role = Role::query()->firstOrCreate(['nama_role' => 'Admin LSP']);
        User::query()->create([
            'id_role' => $role->id_role,
            'nama' => 'Admin Expired',
            'email' => 'expired@example.test',
            'password' => Hash::make('OldPassword123!'),
            'status' => 'aktif',
        ]);

        $this->post(route('password.email'), [
            'email' => 'expired@example.test',
        ])->assertRedirect(route('password.verify.form'));

        $sentCode = null;
        Mail::assertSent(PasswordResetCodeMail::class, function (PasswordResetCodeMail $mail) use (&$sentCode): bool {
            $sentCode = $mail->code;

            return true;
        });

        $this->travel(11)->minutes();

        $this->post(route('password.verify'), ['code' => $sentCode])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');
    }
}
