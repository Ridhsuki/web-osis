<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Contracts\PasskeyUser;

test('passkey routes are unavailable', function () {
    $endpoints = [
        ['post', '/user/passkeys'],
        ['get', '/user/passkeys/options'],
        ['delete', '/user/passkeys/1'],
        ['post', '/passkeys/login'],
        ['get', '/passkeys/login/options'],
        ['post', '/passkeys/confirm'],
        ['get', '/passkeys/confirm/options'],
        ['get', '/.well-known/passkey-endpoints'],
    ];

    foreach ($endpoints as [$method, $uri]) {
        $this->{$method}($uri)->assertNotFound();
    }

    foreach ([
        'passkey.confirm',
        'passkey.confirm-options',
        'passkey.login',
        'passkey.login-options',
        'passkey.store',
        'passkey.registration-options',
        'passkey.destroy',
        'well-known.passkeys',
    ] as $routeName) {
        expect(Route::has($routeName))->toBeFalse();
    }
});

test('the user model does not support passkeys', function () {
    $user = User::factory()->make();

    expect($user)->not->toBeInstanceOf(PasskeyUser::class)
        ->and(method_exists($user, 'passkeys'))->toBeFalse();
});
