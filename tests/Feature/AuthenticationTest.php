<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\InMemoryUserProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    /** @var list<User> */
    private array $users = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['admin', 'guru', 'kepsek'] as $index => $role) {
            $user = new User;
            $user->setRawAttributes([
                'id' => $index + 1,
                'name' => ucfirst($role).' Demo',
                'email' => $role.'@example.test',
                'password' => Hash::make('kata-sandi-uji'),
                'role' => $role,
            ]);
            $this->users[] = $user;
        }

        Auth::provider('test-memory', fn ($app, array $config) => new InMemoryUserProvider($this->users));
        config(['auth.providers.users.driver' => 'test-memory']);
        Auth::forgetGuards();
    }

    public function test_login_page_contains_a_csrf_protected_form_and_no_public_registration(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertDontSee('Register');
    }

    public function test_each_role_is_redirected_to_its_own_dashboard_after_login(): void
    {
        foreach ($this->users as $user) {
            $this->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'kata-sandi-uji',
            ])->assertRedirect(route($user->role.'.dashboard'));

            $this->assertAuthenticatedAs($user, 'web');
            $this->post(route('logout'))->assertRedirect(route('login'));
            $this->assertGuest('web');
        }
    }

    public function test_login_regenerates_the_session_identifier(): void
    {
        $this->get(route('login'));
        $session = app('session')->driver();
        $oldSessionId = $session->getId();

        $this->post(route('login.store'), [
            'email' => 'admin@example.test',
            'password' => 'kata-sandi-uji',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertNotSame($oldSessionId, $session->getId());
    }

    public function test_invalid_credentials_are_rejected_without_returning_the_password(): void
    {
        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'admin@example.test',
            'password' => 'kata-sandi-salah',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('email')
            ->assertDontSee('kata-sandi-salah');

        $this->assertGuest('web');
        $this->assertFalse(session()->has('_old_input.password'));
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        RateLimiter::clear('login-ip:127.0.0.1');
        RateLimiter::clear('login-user:admin@example.test|127.0.0.1');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))->post(route('login.store'), [
                'email' => 'admin@example.test',
                'password' => 'kata-sandi-salah',
            ])->assertRedirect(route('login'));
        }

        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'admin@example.test',
            'password' => 'kata-sandi-salah',
        ])->assertTooManyRequests();
    }

    public function test_each_role_can_only_open_its_own_dashboard(): void
    {
        $dashboardRoutes = [
            'admin' => 'admin.dashboard',
            'guru' => 'guru.dashboard',
            'kepsek' => 'kepsek.dashboard',
        ];

        foreach ($this->users as $user) {
            $this->actingAs($user, 'web');

            foreach ($dashboardRoutes as $role => $routeName) {
                $response = $this->get(route($routeName));

                if ($role === $user->role) {
                    $response->assertOk()
                        ->assertSee('data-account-dropdown', false)
                        ->assertSee('Profil Pengguna')
                        ->assertSee('Pengaturan Akun')
                        ->assertSee(route('logout'));
                } else {
                    $response->assertForbidden();
                }
            }

            Auth::guard('web')->logout();
        }
    }

    public function test_dashboard_requires_authentication_and_routes_users_by_role(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $guru = $this->users[1];
        $this->actingAs($guru, 'web')
            ->get(route('dashboard'))
            ->assertRedirect(route('guru.dashboard'));
    }

    public function test_profile_menu_opens_the_signed_in_users_profile(): void
    {
        foreach ($this->users as $user) {
            $this->actingAs($user, 'web')
                ->get(route('profile.show'))
                ->assertOk()
                ->assertSee('Profil Pengguna')
                ->assertSee($user->email);

            Auth::guard('web')->logout();
        }
    }

    public function test_logout_clears_the_authenticated_session_and_rotates_its_token(): void
    {
        $this->actingAs($this->users[0], 'web');
        $dashboardResponse = $this->get(route('admin.dashboard'));
        $dashboardResponse->assertOk();
        $this->assertStringContainsString('no-store', $dashboardResponse->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-cache', $dashboardResponse->headers->get('Cache-Control'));

        $session = app('session')->driver();
        $oldSessionId = $session->getId();
        $oldToken = $session->token();

        $logoutResponse = $this->post(route('logout'));
        $logoutResponse->assertRedirect(route('login'));
        $this->assertStringContainsString('no-store', $logoutResponse->headers->get('Cache-Control'));

        $this->assertGuest('web');
        $this->assertNotSame($oldSessionId, $session->getId());
        $this->assertNotSame($oldToken, $session->token());

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }
}
