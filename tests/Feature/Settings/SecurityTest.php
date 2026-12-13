<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

test('security page is displayed', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/security')
            ->where('canManageTwoFactor', true)
            ->where('twoFactorEnabled', false)
            ->where('requiresConfirmation', true)
            ->missing('canManagePasskeys')
            ->missing('passkeys')
            ->missing('auth.user.password')
            ->missing('auth.user.two_factor_secret')
            ->missing('auth.user.two_factor_recovery_codes')
            ->missing('auth.user.two_factor_confirmed_at'),
        );
});

test('security page requires password confirmation when enabled', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    $user = User::factory()->create();

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $response = $this->actingAs($user)
        ->get(route('security.edit'));

    $response->assertRedirect(route('password.confirm'));
});

test('security page renders without two factor when feature is disabled', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    config(['fortify.features' => []]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/security')
            ->where('canManageTwoFactor', false)
            ->missing('twoFactorEnabled')
            ->missing('requiresConfirmation')
            ->missing('canManagePasskeys')
            ->missing('passkeys'),
        );
});

test('guests cannot access the security page or update password', function () {
    $this->get(route('security.edit'))
        ->assertRedirect(route('login'));

    $this->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertRedirect(route('login'));
});

test('password can be updated without changing username or email and flashes Indonesian feedback', function () {
    $user = User::factory()->withoutEmail()->create([
        'username' => 'admin.sandi',
    ]);

    $response = $this
        ->actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('security.edit'));

    expect(session('inertia.flash_data.toast'))->toBe([
        'type' => 'success',
        'message' => 'Kata sandi berhasil diperbarui.',
    ]);

    $this->assertAuthenticatedAs($user);

    $user->refresh();

    expect(Hash::check('new-secure-password', $user->password))->toBeTrue()
        ->and($user->username)->toBe('admin.sandi')
        ->and($user->email)->toBeNull();
});

test('correct current password must be provided to update password with Indonesian error', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response
        ->assertSessionHasErrors('current_password')
        ->assertRedirect(route('security.edit'));

    expect(session('errors')->first('current_password'))->toBe('Kata sandi saat ini salah.')
        ->and(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('missing current password, weak password, and confirmation mismatch are rejected in Indonesian', function () {
    $user = User::factory()->create();

    $missingCurrent = $this
        ->actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => '',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $missingCurrent->assertSessionHasErrors('current_password');
    expect(session('errors')->first('current_password'))->toBe('Kata sandi saat ini wajib diisi.');

    $weakPassword = $this
        ->actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);

    $weakPassword->assertSessionHasErrors('password');
    expect(session('errors')->first('password'))->toBe('Kata sandi minimal 8 karakter.');

    $mismatchPassword = $this
        ->actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'new-secure-password',
            'password_confirmation' => 'different-password',
        ]);

    $mismatchPassword->assertSessionHasErrors('password');
    expect(session('errors')->first('password'))->toBe('Konfirmasi kata sandi tidak cocok.')
        ->and(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('administrator can enroll, confirm, manage recovery codes, authenticate with TOTP, and disable 2FA', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withoutEmail()->create([
        'username' => 'admin.totp',
    ]);

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('two-factor.enable'))
        ->assertRedirect();

    $user->refresh();

    expect($user->two_factor_secret)->not->toBeNull()
        ->and($user->two_factor_recovery_codes)->not->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull()
        ->and($user->hasEnabledTwoFactorAuthentication())->toBeFalse();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->getJson(route('two-factor.qr-code'))
        ->assertOk()
        ->assertJsonStructure(['svg', 'url']);

    $secretResponse = $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->getJson(route('two-factor.secret-key'))
        ->assertOk()
        ->assertJsonStructure(['secretKey']);

    $decryptedSecret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);
    expect($secretResponse->json('secretKey'))->toBe($decryptedSecret);

    $invalidConfirm = $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->from(route('security.edit'))
        ->post(route('two-factor.confirm'), [
            'code' => '000000',
        ]);

    $invalidConfirm->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', ['code']);
    expect(session('errors')->getBag('confirmTwoFactorAuthentication')->first('code'))
        ->toBe('Kode autentikasi dua faktor yang diberikan tidak valid.');
    expect($user->refresh()->two_factor_confirmed_at)->toBeNull();

    $google2fa = app(Google2FA::class);
    $otpCode = $google2fa->getCurrentOtp($decryptedSecret);

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('two-factor.confirm'), [
            'code' => $otpCode,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect($user->refresh()->hasEnabledTwoFactorAuthentication())->toBeTrue()
        ->and($user->two_factor_confirmed_at)->not->toBeNull();

    $codesResponse = $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->getJson(route('two-factor.recovery-codes'))
        ->assertOk();

    $initialCodes = $codesResponse->json();
    expect($initialCodes)->toBeArray()->toHaveCount(8);

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('two-factor.regenerate-recovery-codes'))
        ->assertRedirect();

    $regeneratedCodes = $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->getJson(route('two-factor.recovery-codes'))
        ->assertOk()
        ->json();

    expect($regeneratedCodes)->toBeArray()->toHaveCount(8)
        ->and($regeneratedCodes)->not->toBe($initialCodes);

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/security')
            ->where('twoFactorEnabled', true)
            ->missing('recoveryCodes')
            ->missing('twoFactorSecret')
            ->missing('auth.user.two_factor_secret')
            ->missing('auth.user.two_factor_recovery_codes'),
        );

    $this->post(route('logout'));
    $this->assertGuest();

    $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ])->assertRedirect(route('two-factor.login'));

    $challengeCode = $google2fa->oathTotp($decryptedSecret, $google2fa->getTimestamp() + 1);

    $this->post(route('two-factor.login.store'), [
        'code' => $challengeCode,
    ])->assertRedirect('/admin');

    $this->assertAuthenticatedAs($user);

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('two-factor.disable'))
        ->assertRedirect();

    $user->refresh();

    expect($user->hasEnabledTwoFactorAuthentication())->toBeFalse()
        ->and($user->two_factor_secret)->toBeNull()
        ->and($user->two_factor_recovery_codes)->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull();
});

test('settings pages do not contain obsolete account deletion, passkey, appearance, or verification UI', function () {
    $profileSource = file_get_contents(resource_path('js/pages/settings/profile.tsx'));
    $securitySource = file_get_contents(resource_path('js/pages/settings/security.tsx'));
    $layoutSource = file_get_contents(resource_path('js/layouts/settings/layout.tsx'));

    expect($profileSource)->not->toBeFalse()
        ->and($securitySource)->not->toBeFalse()
        ->and($layoutSource)->not->toBeFalse();

    foreach ([$profileSource, $securitySource, $layoutSource] as $source) {
        expect($source)
            ->not->toContain('DeleteUser')
            ->not->toContain('passkey')
            ->not->toContain('Passkey')
            ->not->toContain('appearance')
            ->not->toContain('Appearance')
            ->not->toContain('mustVerifyEmail')
            ->not->toContain('verification.send')
            ->not->toContain('/register')
            ->not->toContain('/forgot-password');
    }
});
