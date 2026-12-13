<?php

use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to login when accessing or updating profile settings', function () {
    $this->get(route('profile.edit'))
        ->assertRedirect(route('login'));

    $this->patch(route('profile.update'), [
        'name' => 'Guest User',
        'username' => 'guest.user',
        'email' => null,
    ])->assertRedirect(route('login'));
});

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('profile.edit'));

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('settings/profile'));
});

test('profile information can be updated with Indonesian flash feedback', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'username' => 'osis.admin_1',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect(session('inertia.flash_data.toast'))->toBe([
        'type' => 'success',
        'message' => 'Profil berhasil diperbarui.',
    ]);

    $user->refresh();

    expect($user->name)->toBe('Test User')
        ->and($user->username)->toBe('osis.admin_1')
        ->and($user->email)->toBe('test@example.com');
});

test('existing username and email remain valid when unchanged or only casing changes', function () {
    $user = User::factory()->create([
        'name' => 'Ketua OSIS',
        'username' => 'ketua.osis',
        'email' => 'ketua@example.com',
    ]);

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Ketua OSIS Periode Baru',
            'username' => '  KETUA.OSIS  ',
            'email' => '  KETUA@Example.com  ',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->name)->toBe('Ketua OSIS Periode Baru')
        ->and($user->username)->toBe('ketua.osis')
        ->and($user->email)->toBe('ketua@example.com');
});

test('profile can be updated without an email when the user already has null email', function () {
    $user = User::factory()->withoutEmail()->create([
        'name' => 'Bendahara Lama',
        'username' => 'bendahara.osis',
    ]);

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Bendahara Baru',
            'username' => 'bendahara.osis',
            'email' => null,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->name)->toBe('Bendahara Baru')
        ->and($user->username)->toBe('bendahara.osis')
        ->and($user->email)->toBeNull();
});

test('profile information can be updated with null, empty, or whitespace email', function (mixed $emailInput) {
    $user = User::factory()->create([
        'username' => 'osis.sekretaris',
        'email' => 'sekretaris@example.com',
    ]);

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Sekretaris OSIS',
            'username' => 'osis.sekretaris',
            'email' => $emailInput,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->email)->toBeNull();
})->with([
    'empty string' => [''],
    'whitespace only' => ['   '],
    'null value' => [null],
]);

test('username is stored in lowercase so the user can still log in', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'username' => 'Ketua.OSIS-2026',
            'email' => $user->email,
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->username)->toBe('ketua.osis-2026');

    $this->post(route('logout'));

    $this->post(route('login.store'), [
        'username' => 'KETUA.OSIS-2026',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
});

test('username must be unique regardless of case on profile update', function () {
    User::factory()->create(['username' => 'taken.user']);

    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'username' => 'Taken.User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasErrors('username')
        ->assertRedirect(route('profile.edit'));
});

test('username shorter than 3 characters is rejected on profile update', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'username' => 'ab',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasErrors('username')
        ->assertRedirect(route('profile.edit'));
});

test('username longer than 50 characters is rejected on profile update', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'username' => str_repeat('a', 51),
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasErrors('username')
        ->assertRedirect(route('profile.edit'));
});

test('invalid username characters are rejected on profile update', function (string $invalidUsername) {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'username' => $invalidUsername,
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasErrors('username')
        ->assertRedirect(route('profile.edit'));
})->with([
    'spaces' => ['invalid user'],
    'at symbol' => ['user@example'],
    'exclamation' => ['user!name'],
    'slash' => ['user/name'],
]);

test('email is stored in lowercase on profile update', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'username' => $user->username,
            'email' => 'Test@Example.com',
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->email)->toBe('test@example.com');
});

test('email must be unique regardless of case on profile update', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'username' => $user->username,
            'email' => 'Taken@Example.com',
        ]);

    $response
        ->assertSessionHasErrors('email')
        ->assertRedirect(route('profile.edit'));
});

test('invalid email formats are rejected on profile update', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'username' => $user->username,
            'email' => 'not-an-email',
        ]);

    $response
        ->assertSessionHasErrors('email')
        ->assertRedirect(route('profile.edit'));
});

test('required fields and failed profile validation return Indonesian errors without partial updates', function () {
    $otherUser = User::factory()->create([
        'username' => 'taken.admin',
        'email' => 'taken@example.com',
    ]);

    $user = User::factory()->create([
        'name' => 'Nama Asli',
        'username' => 'username.asli',
        'email' => 'asli@example.com',
    ]);

    $missingRequired = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => '',
            'username' => '',
            'email' => 'baru@example.com',
        ]);

    $missingRequired
        ->assertSessionHasErrors(['name', 'username'])
        ->assertRedirect(route('profile.edit'));

    expect(session('errors')->first('name'))->toBe('Nama wajib diisi.')
        ->and(session('errors')->first('username'))->toBe('Username wajib diisi.');

    $user->refresh();

    expect($user->name)->toBe('Nama Asli')
        ->and($user->username)->toBe('username.asli')
        ->and($user->email)->toBe('asli@example.com');

    $duplicateResponse = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => 'Nama Baru Tidak Tersimpan',
            'username' => $otherUser->username,
            'email' => $otherUser->email,
        ]);

    $duplicateResponse
        ->assertSessionHasErrors(['username', 'email'])
        ->assertRedirect(route('profile.edit'));

    expect(session('errors')->first('username'))->toBe('Username sudah digunakan.')
        ->and(session('errors')->first('email'))->toBe('Alamat email sudah digunakan.');

    $user->refresh();

    expect($user->name)->toBe('Nama Asli')
        ->and($user->username)->toBe('username.asli')
        ->and($user->email)->toBe('asli@example.com');
});

test('shared Inertia auth user props stay minimal and never expose sensitive fields', function () {
    $userWithEmail = User::factory()->withTwoFactor()->create([
        'name' => 'Admin Dengan Email',
        'username' => 'admin.lengkap',
        'email' => 'admin@example.com',
    ]);

    $this->actingAs($userWithEmail)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/profile')
            ->where('auth.user', [
                'id' => $userWithEmail->id,
                'name' => 'Admin Dengan Email',
                'username' => 'admin.lengkap',
                'email' => 'admin@example.com',
            ])
            ->missing('auth.user.password')
            ->missing('auth.user.two_factor_secret')
            ->missing('auth.user.two_factor_recovery_codes')
            ->missing('auth.user.two_factor_confirmed_at')
            ->missing('auth.user.remember_token'),
        );

    $userWithoutEmail = User::factory()->withoutEmail()->create([
        'name' => 'Admin Tanpa Email',
        'username' => 'admin.polos',
    ]);

    $this->actingAs($userWithoutEmail)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('auth.user', [
                'id' => $userWithoutEmail->id,
                'name' => 'Admin Tanpa Email',
                'username' => 'admin.polos',
                'email' => null,
            ])
            ->missing('auth.user.password')
            ->missing('auth.user.two_factor_secret')
            ->missing('auth.user.two_factor_recovery_codes')
            ->missing('auth.user.two_factor_confirmed_at')
            ->missing('auth.user.remember_token'),
        );
});

test('profile validation rules validate username and optional email on creation', function () {
    User::factory()->create([
        'username' => 'existing.admin',
        'email' => 'existing@example.com',
    ]);

    $validatorHelper = new class
    {
        use ProfileValidationRules;

        /**
         * @return array<string, mixed>
         */
        public function rules(): array
        {
            return $this->profileRules();
        }
    };

    $rules = $validatorHelper->rules();

    expect(Validator::make([
        'name' => 'New Admin',
        'username' => 'new.admin_01',
        'email' => null,
    ], $rules)->passes())->toBeTrue();

    expect(Validator::make([
        'name' => 'New Admin',
        'username' => 'ab',
        'email' => null,
    ], $rules)->errors()->has('username'))->toBeTrue();

    expect(Validator::make([
        'name' => 'New Admin',
        'username' => str_repeat('x', 51),
        'email' => null,
    ], $rules)->errors()->has('username'))->toBeTrue();

    expect(Validator::make([
        'name' => 'New Admin',
        'username' => 'bad@user',
        'email' => null,
    ], $rules)->errors()->has('username'))->toBeTrue();

    expect(Validator::make([
        'name' => 'New Admin',
        'username' => 'existing.admin',
        'email' => null,
    ], $rules)->errors()->has('username'))->toBeTrue();

    expect(Validator::make([
        'name' => 'New Admin',
        'username' => 'unique.admin',
        'email' => 'existing@example.com',
    ], $rules)->errors()->has('email'))->toBeTrue();
});
