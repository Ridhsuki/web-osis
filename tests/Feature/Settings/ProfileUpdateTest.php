<?php

use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Inertia\Testing\AssertableInertia as Assert;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('profile.edit'));

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('settings/profile'));
});

test('profile information can be updated', function () {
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

    $user->refresh();

    expect($user->name)->toBe('Test User')
        ->and($user->username)->toBe('osis.admin_1')
        ->and($user->email)->toBe('test@example.com');
});

test('profile information can be updated with a null or empty email', function () {
    $user = User::factory()->create([
        'username' => 'osis.sekretaris',
        'email' => 'sekretaris@example.com',
    ]);

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Sekretaris OSIS',
            'username' => 'osis.sekretaris',
            'email' => '',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->email)->toBeNull();
});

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

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home'));

    $this->assertGuest();
    expect($user->fresh())->toBeNull();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrors('password')
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh())->not->toBeNull();
});
