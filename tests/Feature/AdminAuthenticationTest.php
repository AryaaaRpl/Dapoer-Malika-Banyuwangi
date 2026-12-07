<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_is_redirected_to_admin_login(): void
    {
        $this->withoutVite();

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_login_page_renders_for_guests_with_noindex(): void
    {
        $this->withoutVite();

        $response = $this->get(route('admin.login'));
        $response->assertOk();
        $response->assertSee('noindex, nofollow', false);
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
    }

    public function test_user_can_authenticate_and_session_id_is_regenerated_without_dashboard_access(): void
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'email' => 'user@example.test',
            'password' => Hash::make('secret-password-123'),
        ]);

        $this->get(route('admin.login'));
        $oldSessionId = session()->getId();

        $response = $this->post(route('admin.login.store'), [
            'email' => 'user@example.test',
            'password' => 'secret-password-123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldSessionId, session()->getId());

        $this->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_authenticated_user_without_admin_authorization_receives_403(): void
    {
        $this->withoutVite();

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_authenticated_user_visiting_login_is_redirected_to_admin_dashboard_without_loop(): void
    {
        $this->withoutVite();

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.login'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_invalid_credentials_return_generic_error_without_account_enumeration(): void
    {
        $this->withoutVite();

        User::factory()->create([
            'email' => 'known@example.test',
            'password' => Hash::make('correct-password'),
        ]);

        $wrongPassword = $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => 'known@example.test',
            'password' => 'wrong-password',
        ]);

        $unknownEmail = $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => 'unknown@example.test',
            'password' => 'wrong-password',
        ]);

        $wrongPassword->assertRedirect(route('admin.login'))->assertSessionHasErrors('email');
        $unknownEmail->assertRedirect(route('admin.login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        $this->withoutVite();

        User::factory()->create([
            'email' => 'throttle@example.test',
            'password' => Hash::make('correct-password'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.store'), [
                'email' => 'throttle@example.test',
                'password' => 'wrong',
            ])->assertSessionHasErrors('email');
        }

        $throttled = $this->post(route('admin.login.store'), [
            'email' => 'throttle@example.test',
            'password' => 'correct-password',
        ]);

        $throttled->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logout_requires_auth_invalidates_session_and_regenerates_csrf_token(): void
    {
        $this->withoutVite();

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('admin.dashboard'))->assertForbidden();
        $oldToken = session()->token();
        $oldSessionId = session()->getId();

        $response = $this->post(route('admin.logout'));

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest();
        $this->assertNotSame($oldSessionId, session()->getId());
        $this->assertNotSame($oldToken, session()->token());
    }

    public function test_public_routes_remain_accessible(): void
    {
        $this->withoutVite();

        $this->get(route('home'))->assertOk();
        $this->get(route('sitemap'))->assertOk();
    }
}
