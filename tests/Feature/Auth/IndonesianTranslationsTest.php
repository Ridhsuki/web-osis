<?php

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Validator;

test('indonesian auth translations are available without changing global locale', function () {
    expect(config('app.locale'))->toBe('en');

    $originalLocale = App::getLocale();

    try {
        App::setLocale('id');

        expect(__('auth.failed'))->toContain('Username')
            ->and(__('auth.password'))->toBe('Kata sandi yang diberikan salah.')
            ->and(__('auth.throttle', ['seconds' => 30]))->toContain('30 detik');
    } finally {
        App::setLocale($originalLocale);
    }
});

test('indonesian validation translations format username and email messages', function () {
    $originalLocale = App::getLocale();

    try {
        App::setLocale('id');

        $validator = Validator::make(
            [
                'username' => 'ab',
                'email' => 'invalid-email',
            ],
            [
                'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/'],
                'email' => ['nullable', 'email'],
            ],
        );

        expect($validator->fails())->toBeTrue()
            ->and($validator->errors()->first('username'))->toBe('Username minimal 3 karakter.')
            ->and($validator->errors()->first('email'))->toBe('Alamat email harus berupa alamat email yang valid.');

        $regexValidator = Validator::make(
            ['username' => 'invalid@user'],
            ['username' => ['regex:/^[a-z0-9._-]+$/']],
        );

        expect($regexValidator->fails())->toBeTrue()
            ->and($regexValidator->errors()->first('username'))
            ->toBe('Username hanya boleh berisi huruf kecil, angka, titik (.), garis bawah (_), dan tanda hubung (-).');
    } finally {
        App::setLocale($originalLocale);
    }
});
