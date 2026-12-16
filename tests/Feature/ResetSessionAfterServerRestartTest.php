<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ResetSessionAfterServerRestartTest extends TestCase
{
    use RefreshDatabase;

    public function test_http_requests_preserve_acting_as_and_seeded_session_state_in_testing_environment(): void
    {
        $user = User::factory()->admin()->create();

        $response = $this
            ->actingAs($user)
            ->withSession(['seeded_key' => 'seeded_value'])
            ->get(route('profile.edit'));

        $response->assertOk();
        $this->assertAuthenticatedAs($user);
        $response->assertSessionHas('seeded_key', 'seeded_value');
        $response->assertSessionMissing('_server_process_id');

        $secondResponse = $this->get(route('profile.edit'));

        $secondResponse->assertOk();
        $this->assertAuthenticatedAs($user);
        $secondResponse->assertSessionHas('seeded_key', 'seeded_value');
        $secondResponse->assertSessionMissing('_server_process_id');
    }

    public function test_session_authenticated_user_is_not_logged_out_on_first_http_request(): void
    {
        $user = User::factory()->admin()->create();

        Auth::login($user);
        session(['custom_flag' => true]);

        $response = $this->get(route('profile.edit'));

        $response->assertOk();
        $this->assertAuthenticatedAs($user);
        $response->assertSessionHas('custom_flag', true);
        $response->assertSessionMissing('_server_process_id');
    }
}
