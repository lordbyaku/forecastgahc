<?php

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_login_with_name_and_five_digit_pin(): void
    {
        $this->user(Role::Sales, ['name' => 'Lily', 'password' => '54321']);

        $this->post(route('login.attempt'), ['name' => 'lily', 'pin' => '54321'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_wrong_pin_is_rejected(): void
    {
        $this->user(Role::Sales, ['name' => 'Lily', 'password' => '54321']);

        $this->post(route('login.attempt'), ['name' => 'Lily', 'pin' => '11111'])->assertSessionHasErrors('pin');
        $this->assertGuest();
    }

    public function test_pin_must_be_five_digits(): void
    {
        $this->post(route('login.attempt'), ['name' => 'Lily', 'pin' => '123456'])->assertSessionHasErrors('pin');
        $this->post(route('login.attempt'), ['name' => 'Lily', 'pin' => '12a45'])->assertSessionHasErrors('pin');
    }

    public function test_account_locked_after_five_wrong_attempts(): void
    {
        $this->user(Role::Sales, ['name' => 'Lily', 'password' => '54321']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.attempt'), ['name' => 'Lily', 'pin' => '00000']);
        }

        // PIN benar pun ditolak selama terkunci.
        $this->post(route('login.attempt'), ['name' => 'Lily', 'pin' => '54321'])->assertSessionHasErrors('pin');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $this->user(Role::Sales, ['name' => 'Lily', 'password' => '54321', 'is_active' => false]);

        $this->post(route('login.attempt'), ['name' => 'Lily', 'pin' => '54321'])->assertSessionHasErrors('pin');
        $this->assertGuest();
    }

    public function test_user_can_change_own_pin(): void
    {
        $user = $this->user(Role::Sales, ['password' => '11111']);

        $this->actingAs($user)->put(route('profile.pin.update'), [
            'current_pin' => '11111', 'pin' => '22222', 'pin_confirmation' => '22222',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(\Hash::check('22222', $user->fresh()->password));
    }
}
