<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('removed starter routes are unregistered and return expected responses', function () {
    expect(Route::has('home'))->toBeFalse()
        ->and(Route::has('dashboard'))->toBeFalse()
        ->and(Route::has('appearance.edit'))->toBeFalse()
        ->and(Route::has('profile.destroy'))->toBeFalse();

    $this->get('/')->assertNotFound();
    $this->get('/dashboard')->assertNotFound();
    $this->get('/settings/appearance')->assertNotFound();

    $user = User::factory()->create();

    $this->actingAs($user)->get('/dashboard')->assertNotFound();
    $this->actingAs($user)->get('/settings/appearance')->assertNotFound();
    $this->actingAs($user)->delete('/settings/profile', [
        'password' => 'password',
    ])->assertMethodNotAllowed();

    expect($user->fresh())->not->toBeNull();
});

test('root template does not render dark mode class or appearance detection script', function () {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertDontSee('html.dark', false)
        ->assertDontSee('prefers-color-scheme: dark', false);
});

test('authenticated users visiting login redirect to profile settings', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('login'))
        ->assertRedirect(route('profile.edit'));
});
