<?php

use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Route;

test('email verification routes are unavailable', function () {
    $this->get('/email/verify')->assertNotFound();

    $this->get('/email/verify/1/verification-hash')->assertNotFound();

    $this->post('/email/verification-notification')->assertNotFound();

    expect(Route::has('verification.notice'))->toBeFalse()
        ->and(Route::has('verification.verify'))->toBeFalse()
        ->and(Route::has('verification.send'))->toBeFalse();
});

test('the user model does not require email verification', function () {
    expect(User::factory()->make())->not->toBeInstanceOf(MustVerifyEmail::class);
});

test('users without a verified email address can access the dashboard', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk();
});
