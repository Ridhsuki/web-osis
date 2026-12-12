<?php

use App\Models\User;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Validator;
use Inertia\Testing\AssertableInertia as Assert;

test('application branding, locale, and timezone configuration resolve to Indonesian OSIS defaults', function () {
    expect(config('app.name'))->toBe('OSIS SMP Baitul Quran Yogyakarta')
        ->and(config('app.locale'))->toBe('id')
        ->and(config('app.fallback_locale'))->toBe('en')
        ->and(config('app.faker_locale'))->toBe('id_ID')
        ->and(config('app.timezone'))->toBe('Asia/Jakarta')
        ->and(App::getLocale())->toBe('id')
        ->and(date_default_timezone_get())->toBe('Asia/Jakarta');
});

test('root Inertia template renders Indonesian language, OSIS title, and default metadata', function () {
    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSee('<html lang="id"', false)
        ->assertSee('<title>OSIS SMP Baitul Quran Yogyakarta</title>', false)
        ->assertSee('name="description"', false)
        ->assertSee('content="Website resmi OSIS SMP Baitul Quran Yogyakarta."', false)
        ->assertSee('name="application-name"', false)
        ->assertSee('content="OSIS SMP Baitul Quran Yogyakarta"', false);
});

test('Inertia responses share the OSIS application name', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('welcome')
            ->where('name', 'OSIS SMP Baitul Quran Yogyakarta'),
        );

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('name', 'OSIS SMP Baitul Quran Yogyakarta'),
        );
});

test('Indonesian validation and authentication messages load by default with English fallback', function () {
    $validator = Validator::make(
        [
            'username' => '',
            'email' => 'invalid-email',
        ],
        [
            'username' => ['required'],
            'email' => ['email'],
        ],
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('username'))->toBe('Username wajib diisi.')
        ->and($validator->errors()->first('email'))->toBe('Alamat email harus berupa alamat email yang valid.')
        ->and(__('auth.failed'))->toBe('Username atau kata sandi tidak cocok dengan data kami.')
        ->and(__('pagination.next'))->toBe('Next &raquo;');
});
