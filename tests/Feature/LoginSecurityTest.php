<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_logins_temporarily_limit_the_same_email_and_ip(): void
    {
        $user = User::factory()->admin()->create();
        $url = route('login.submit');
        $credentials = ['email' => $user->email, 'password' => 'password'];
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post($url, ['email' => $user->email, 'password' => 'wrong'])
                ->assertSessionHasErrors(['email' => 'Invalid email or password.']);
        }

        $this->post($url, $credentials)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->post($url, $credentials)->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_disabled_account_loses_access_on_the_next_request(): void
    {
        $user = User::factory()->admin()->create();
        $this->actingAs($user)->withSession(['private_data' => true]);
        $user->update(['status' => 2]);

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'))->assertSessionMissing('private_data');
        $this->assertGuest();
        $this->actingAs($user)->getJson(route('notifications.index'))->assertUnauthorized();
    }

    public function test_invalid_password_type_is_rejected(): void
    {
        $user = User::factory()->employee()->create();
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => ['invalid']])
            ->assertSessionHasErrors('password');
        $this->assertGuest();
    }
}
