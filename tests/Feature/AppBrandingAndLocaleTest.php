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
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<html lang="id"', false)
        ->assertDontSee('<html lang="id" class="dark"', false)
        ->assertSee('Beranda - OSIS SMP Baitul Quran Yogyakarta</title>', false)
        ->assertSee('name="description"', false)
        ->assertSee('name="application-name"', false)
        ->assertSee('content="OSIS SMP Baitul Quran Yogyakarta"', false);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('<html lang="id"', false)
        ->assertSee('Masuk Admin - OSIS SMP Baitul Quran Yogyakarta</title>', false)
        ->assertSee('name="robots"', false)
        ->assertSee('content="noindex, nofollow"', false)
        ->assertSee('name="application-name"', false)
        ->assertSee('content="OSIS SMP Baitul Quran Yogyakarta"', false);

    $fallbackHtml = view('app', [
        'page' => [
            'component' => 'home',
            'props' => [],
            'url' => '/',
            'version' => '',
        ],
    ])->render();

    expect($fallbackHtml)
        ->toContain('<html lang="id"')
        ->toContain('<title data-inertia="">OSIS SMP Baitul Quran Yogyakarta</title>')
        ->toContain('content="Website resmi OSIS SMP Baitul Quran Yogyakarta."')
        ->toContain('content="OSIS SMP Baitul Quran Yogyakarta"');
});

test('Inertia responses share the OSIS application name', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('name', 'OSIS SMP Baitul Quran Yogyakarta'),
        );

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/profile')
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
