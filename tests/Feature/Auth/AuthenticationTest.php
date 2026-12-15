<?php

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;

test('login screen can be rendered without public account props or routes', function () {
    expect(Route::has('register'))->toBeFalse()
        ->and(Route::has('password.request'))->toBeFalse()
        ->and(Route::has('password.email'))->toBeFalse();

    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->missing('canResetPassword')
            ->missing('canRegister')
            ->missing('status'),
        );
});

test('login page uses BrandMark, accessible form controls, and no public account links', function () {
    $loginSource = file_get_contents(resource_path('js/pages/auth/login.tsx'));
    $layoutSource = file_get_contents(resource_path('js/layouts/auth/auth-card-layout.tsx'));

    expect($loginSource)->not->toBeFalse()
        ->and($layoutSource)->not->toBeFalse();

    expect($layoutSource)
        ->toContain("import BrandMark from '@/components/brand-mark';")
        ->toContain('<BrandMark')
        ->not->toContain('<svg');

    expect($loginSource)
        ->toContain("import { store } from '@/routes/login';")
        ->toContain('{...store.form()}')
        ->toContain('disableWhileProcessing')
        ->toContain('htmlFor="username"')
        ->toContain('id="username"')
        ->toContain('name="username"')
        ->toContain('htmlFor="password"')
        ->toContain('id="password"')
        ->toContain('name="password"')
        ->toContain('htmlFor="remember"')
        ->toContain('id="remember"')
        ->toContain('name="remember"')
        ->toContain('aria-invalid')
        ->toContain('aria-describedby')
        ->toContain('id="username-error"')
        ->toContain('id="password-error"')
        ->toContain('id="login-error-summary"')
        ->toContain('role="alert"')
        ->toContain('aria-live="assertive"')
        ->not->toContain('/register')
        ->not->toContain('/forgot-password')
        ->not->toContain('password.request')
        ->not->toContain('Lupa kata sandi')
        ->not->toContain('Daftar');
});

test('users can authenticate using username and password and redirect to admin', function () {
    $user = User::factory()->create([
        'username' => 'osis.admin',
    ]);

    $this->get(route('login'));
    $initialSessionId = session()->getId();

    $response = $this->post(route('login.store'), [
        'username' => 'osis.admin',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect('/admin');
    expect(session()->getId())->not->toBe($initialSessionId);
});

test('users can authenticate with remember me enabled', function () {
    $user = User::factory()->create([
        'username' => 'osis.remember',
    ]);

    $response = $this->post(route('login.store'), [
        'username' => 'osis.remember',
        'password' => 'password',
        'remember' => 'on',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect('/admin')
        ->assertCookie(Auth::guard()->getRecallerName());

    expect($user->fresh()->getRememberToken())->not->toBeNull();
});

test('users can authenticate regardless of username input casing', function () {
    $user = User::factory()->create([
        'username' => 'osis.ketua',
    ]);

    $response = $this->post(route('login.store'), [
        'username' => 'OSIS.Ketua',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect('/admin');
});

test('users without an email address can authenticate and use the app', function () {
    $user = User::factory()->withoutEmail()->create([
        'username' => 'admin.tanpa.email',
    ]);

    $response = $this->post(route('login.store'), [
        'username' => 'admin.tanpa.email',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect('/admin');

    $this->get(route('profile.edit'))->assertOk();
});

test('users with two factor enabled are redirected to two factor challenge', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $response = $this->post(route('login'), [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $response->assertSessionHas('login.id', $user->id);
    $this->assertGuest();
});

test('invalid username and invalid password return the same generic Indonesian authentication error', function () {
    $user = User::factory()->create([
        'username' => 'valid.user',
    ]);

    $unknownResponse = $this->from(route('login'))->post(route('login.store'), [
        'username' => 'unknown.user',
        'password' => 'password',
    ]);

    $unknownResponse->assertRedirect(route('login'))
        ->assertSessionHasErrors('username');
    $unknownError = session('errors')->first('username');
    $this->assertGuest();

    $wrongPasswordResponse = $this->from(route('login'))->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'wrong-password',
    ]);

    $wrongPasswordResponse->assertRedirect(route('login'))
        ->assertSessionHasErrors('username');
    $wrongPasswordError = session('errors')->first('username');
    $this->assertGuest();

    expect($unknownError)
        ->toBe('Username atau kata sandi tidak cocok dengan data kami.')
        ->toBe($wrongPasswordError);

    $this->followingRedirects()
        ->from(route('login'))
        ->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'wrong-password',
        ])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('errors.username', 'Username atau kata sandi tidak cocok dengan data kami.'),
        );
});

test('users can logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $sessionId = session()->getId();

    $response = $this->post(route('logout'));

    $response->assertRedirect('/');

    $this->assertGuest();
    expect(session()->getId())->not->toBe($sessionId);
});

test('sixth failed login attempt within a minute is throttled without exposing username existence and allows retry after decay', function () {
    Event::fake([Lockout::class]);

    $user = User::factory()->create([
        'username' => 'osis.throttle',
    ]);

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $response = $this->from(route('login'))->post(route('login.store'), [
            'username' => $attempt % 2 === 0 ? 'OSIS.THROTTLE' : $user->username,
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        expect(session('errors')->first('username'))
            ->toBe('Username atau kata sandi tidak cocok dengan data kami.');
    }

    Event::assertNotDispatched(Lockout::class);

    $throttledResponse = $this->from(route('login'))->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $throttledResponse->assertRedirect(route('login'))
        ->assertSessionHasErrors('username');
    $this->assertGuest();
    Event::assertDispatched(Lockout::class);

    $knownThrottleMessage = session('errors')->first('username');

    expect($knownThrottleMessage)
        ->toContain('Terlalu banyak percobaan masuk. Silakan coba lagi dalam')
        ->not->toContain($user->username);

    $this->followingRedirects()
        ->from(route('login'))
        ->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'password',
        ])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('errors.username', $knownThrottleMessage),
        );

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->from(route('login'))->post(route('login.store'), [
            'username' => 'unknown.throttle',
            'password' => 'wrong-password',
        ])->assertRedirect(route('login'));
    }

    $unknownThrottledJson = $this->postJson(route('login.store'), [
        'username' => 'unknown.throttle',
        'password' => 'wrong-password',
    ]);

    $unknownThrottledJson->assertTooManyRequests()
        ->assertJsonValidationErrors('username');

    expect($unknownThrottledJson->json('errors.username.0'))
        ->toContain('Terlalu banyak percobaan masuk. Silakan coba lagi dalam')
        ->not->toContain('unknown.throttle');

    $this->travel(61)->seconds();

    $retryResponse = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $retryResponse->assertRedirect('/admin');
});

test('login throttling normalizes username casing and surrounding whitespace', function () {
    $user = User::factory()->create([
        'username' => 'osis.space',
    ]);

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->from(route('login'))->post(route('login.store'), [
            'username' => str_repeat(' ', $attempt).'OSIS.SPACE'.str_repeat(' ', 6 - $attempt),
            'password' => 'wrong-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');
    }

    $throttledResponse = $this->from(route('login'))->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $throttledResponse->assertRedirect(route('login'))
        ->assertSessionHasErrors('username');
    $this->assertGuest();

    expect(session('errors')->first('username'))
        ->toContain('Terlalu banyak percobaan masuk. Silakan coba lagi dalam')
        ->not->toContain($user->username);
});
