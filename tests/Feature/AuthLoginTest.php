<?php

namespace Tests\Feature;

use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthLoginTest extends TestCase
{
    public function test_login_fields_are_blank_and_autofill_is_disabled(): void
    {
        $this->get(route('login.page'))
            ->assertOk()
            ->assertSee('value=""', false)
            ->assertSee('autocomplete="off"', false);
    }

    public function test_failed_login_does_not_restore_submitted_credentials(): void
    {
        $this->withoutMiddleware(RedirectIfAuthenticated::class);

        Auth::shouldReceive('attempt')
            ->once()
            ->andReturn(false);

        $this->from(route('login.page'))
            ->post(route('login.process'), [
                'email' => 'unknown@example.test',
                'password' => 'invalid-password',
            ])
            ->assertRedirect(route('login.page'))
            ->assertSessionHasErrors('email')
            ->assertSessionMissing('_old_input.email')
            ->assertSessionMissing('_old_input.password');
    }
}
