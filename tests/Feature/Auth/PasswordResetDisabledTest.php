<?php

use Illuminate\Support\Facades\Route;

test('forgot password routes are unavailable', function () {
    $this->get('/forgot-password')->assertNotFound();

    $this->post('/forgot-password', [
        'email' => 'admin@example.com',
    ])->assertNotFound();

    expect(Route::has('password.request'))->toBeFalse()
        ->and(Route::has('password.email'))->toBeFalse();
});

test('password reset routes are unavailable', function () {
    $this->get('/reset-password/fake-token')->assertNotFound();

    $this->post('/reset-password', [
        'token' => 'fake-token',
        'email' => 'admin@example.com',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertNotFound();

    expect(Route::has('password.reset'))->toBeFalse()
        ->and(Route::has('password.update'))->toBeFalse();
});
