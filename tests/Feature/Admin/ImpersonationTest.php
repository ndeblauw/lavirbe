<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Ndeblauw\BlueAdmin\Http\Controllers\UserLoginAsController;

it('registers no impersonation routes', function () {
    $impersonationRoutes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_contains($route->uri(), 'login-as')
            || str_contains($route->getActionName(), UserLoginAsController::class));

    expect(Route::has('loginas'))->toBeFalse()
        ->and(Route::has('stoploginas'))->toBeFalse()
        ->and($impersonationRoutes)->toBeEmpty();
});

it('refuses impersonation for an administrator', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $target = User::factory()->create();

    $this->actingAs($admin)
        ->get("/users/{$target->id}/login-as")
        ->assertNotFound()
        ->assertSessionMissing('loginas');

    $this->assertAuthenticatedAs($admin);
});

it('refuses impersonation for a non-administrator', function () {
    $user = User::factory()->create(['is_admin' => false]);
    $target = User::factory()->create();

    $this->actingAs($user)
        ->get("/users/{$target->id}/login-as")
        ->assertNotFound()
        ->assertSessionMissing('loginas');

    $this->assertAuthenticatedAs($user);
});

it('returns 404 for a guest instead of redirecting to login', function () {
    $target = User::factory()->create();

    $this->get("/users/{$target->id}/login-as")
        ->assertNotFound()
        ->assertSessionMissing('loginas');

    $this->assertGuest();
});

it('returns 404 when an old impersonation URI is used', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $target = User::factory()->create();

    $this->actingAs($admin)
        ->get("/admin/login-as/{$target->id}")
        ->assertNotFound()
        ->assertSessionMissing('loginas');

    $this->assertAuthenticatedAs($admin);
});

it('does not restore the original account through the stop route', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $impersonatedUser = User::factory()->create();

    $this->actingAs($impersonatedUser)
        ->withSession(['loginas' => $admin->id])
        ->get('/stop-login-as')
        ->assertNotFound()
        ->assertSessionHas('loginas', $admin->id);

    $this->assertAuthenticatedAs($impersonatedUser);
});

it('stays disabled in production', function () {
    expect(config('blue-admin.login_as_route_middleware'))->toBe([])
        ->and(config('blue-admin.login_as_enabled_in_production'))->toBeFalse()
        ->and(Route::has('loginas'))->toBeFalse()
        ->and(Route::has('stoploginas'))->toBeFalse();
});
