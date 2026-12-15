<?php

use App\Models\HomepageSlot;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Process\Process;

beforeEach(function () {
    config([
        'seeding.users' => [],
        'seeding.invalid' => false,
    ]);
});

function configuredSeedUser(array $overrides = []): array
{
    return array_merge([
        'name' => 'Admin OSIS',
        'username' => 'osis.admin',
        'email' => 'admin@example.com',
        'password' => 'Strong-Pass-123!',
    ], $overrides);
}

test('missing seeding configuration skips safely', function () {
    config(['seeding' => []]);

    $this->seed(UserSeeder::class);

    expect(User::query()->count())->toBe(0);
});

test('empty seeding configuration skips safely', function () {
    config(['seeding.users' => []]);

    $this->seed(UserSeeder::class);

    expect(User::query()->count())->toBe(0);
});

test('creates one configured user with normalized values', function () {
    config([
        'seeding.users' => [[
            'name' => '  Admin OSIS  ',
            'username' => '  Osis.Admin  ',
            'email' => '  Admin@Example.COM  ',
            'password' => 'Strong-Pass-123!',
        ]],
    ]);

    $this->seed(UserSeeder::class);

    $user = User::query()->sole();

    expect($user->name)->toBe('Admin OSIS')
        ->and($user->username)->toBe('osis.admin')
        ->and($user->email)->toBe('admin@example.com')
        ->and($user->password)->not->toBe('Strong-Pass-123!')
        ->and(Hash::check('Strong-Pass-123!', $user->password))->toBeTrue();
});

test('creates multiple configured users in one run', function () {
    config([
        'seeding.users' => [
            configuredSeedUser(),
            configuredSeedUser([
                'name' => 'User OSIS',
                'username' => 'osis.user',
                'email' => 'user@example.com',
                'password' => 'Another-Pass-456!',
            ]),
        ],
    ]);

    $this->seed(UserSeeder::class);

    expect(User::query()->count())->toBe(2)
        ->and(User::query()->where('username', 'osis.admin')->exists())->toBeTrue()
        ->and(User::query()->where('username', 'osis.user')->exists())->toBeTrue();
});

test('falls back to the normalized username when name is missing or blank', function () {
    config([
        'seeding.users' => [
            [
                'username' => 'Osis.Admin',
                'email' => null,
                'password' => 'Strong-Pass-123!',
            ],
            [
                'name' => '   ',
                'username' => 'Osis.User',
                'email' => '',
                'password' => 'Another-Pass-456!',
            ],
        ],
    ]);

    $this->seed(UserSeeder::class);

    $admin = User::query()->where('username', 'osis.admin')->sole();
    $user = User::query()->where('username', 'osis.user')->sole();

    expect($admin->name)->toBe('osis.admin')
        ->and($admin->email)->toBeNull()
        ->and($user->name)->toBe('osis.user')
        ->and($user->email)->toBeNull();
});

test('rejects invalid configured entries before writing any users', function (mixed $entry) {
    config(['seeding.users' => [$entry]]);

    expect(fn () => $this->seed(UserSeeder::class))
        ->toThrow(ValidationException::class);

    expect(User::query()->count())->toBe(0);
})->with([
    'missing username' => [array_diff_key(configuredSeedUser(), ['username' => true])],
    'missing password' => [array_diff_key(configuredSeedUser(), ['password' => true])],
    'invalid username characters' => [configuredSeedUser(['username' => 'invalid user'])],
    'username shorter than 3 characters' => [configuredSeedUser(['username' => 'ab'])],
    'username longer than 50 characters' => [configuredSeedUser(['username' => str_repeat('a', 51)])],
    'invalid email format' => [configuredSeedUser(['email' => 'not-an-email'])],
    'non-string username' => [configuredSeedUser(['username' => 12345])],
    'non-string password' => [configuredSeedUser(['password' => 12345678])],
    'non-string email' => [configuredSeedUser(['email' => ['admin@example.com']])],
    'non-array entry' => ['not-an-object'],
]);

test('rejects weak passwords using the password defaults', function () {
    config(['seeding.users' => [configuredSeedUser(['password' => 'short'])]]);

    expect(fn () => $this->seed(UserSeeder::class))
        ->toThrow(ValidationException::class);

    expect(User::query()->count())->toBe(0);
});

test('rejects duplicate configured usernames case-insensitively', function () {
    config([
        'seeding.users' => [
            configuredSeedUser(['username' => 'Admin.One']),
            configuredSeedUser(['username' => 'admin.one', 'email' => 'second@example.com']),
        ],
    ]);

    expect(fn () => $this->seed(UserSeeder::class))
        ->toThrow(ValidationException::class);

    expect(User::query()->count())->toBe(0);
});

test('rejects duplicate configured email addresses case-insensitively', function () {
    config([
        'seeding.users' => [
            configuredSeedUser(['username' => 'admin.one']),
            configuredSeedUser(['username' => 'admin.two', 'email' => 'ADMIN@example.com']),
        ],
    ]);

    expect(fn () => $this->seed(UserSeeder::class))
        ->toThrow(ValidationException::class);

    expect(User::query()->count())->toBe(0);
});

test('leaves no partial users when any configured entry is invalid', function () {
    config([
        'seeding.users' => [
            configuredSeedUser(),
            configuredSeedUser([
                'username' => 'osis.user',
                'email' => 'user@example.com',
                'password' => 'short',
            ]),
        ],
    ]);

    expect(fn () => $this->seed(UserSeeder::class))
        ->toThrow(ValidationException::class);

    expect(User::query()->count())->toBe(0);
});

test('rejects an email that belongs to another existing user', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    config([
        'seeding.users' => [
            configuredSeedUser(['username' => 'new.admin', 'email' => 'Taken@Example.com']),
        ],
    ]);

    expect(fn () => $this->seed(UserSeeder::class))
        ->toThrow(ValidationException::class);

    expect(User::query()->count())->toBe(1)
        ->and(User::query()->where('username', 'new.admin')->exists())->toBeFalse();
});

test('does not modify an existing user with the same username', function () {
    $existing = User::factory()->create([
        'name' => 'Existing Admin',
        'username' => 'osis.admin',
        'email' => 'existing@example.com',
        'password' => Hash::make('Original-Pass-123!'),
    ]);

    config([
        'seeding.users' => [
            configuredSeedUser([
                'name' => 'Replacement Name',
                'email' => 'replacement@example.com',
                'password' => 'Replacement-Pass-456!',
            ]),
        ],
    ]);

    $this->seed(UserSeeder::class);

    $existing->refresh();

    expect(User::query()->count())->toBe(1)
        ->and($existing->name)->toBe('Existing Admin')
        ->and($existing->email)->toBe('existing@example.com')
        ->and(Hash::check('Original-Pass-123!', $existing->password))->toBeTrue()
        ->and(Hash::check('Replacement-Pass-456!', $existing->password))->toBeFalse();
});

test('running the seeder twice is idempotent and preserves existing values', function () {
    config([
        'seeding.users' => [
            configuredSeedUser(),
            configuredSeedUser([
                'username' => 'osis.user',
                'email' => null,
                'password' => 'Another-Pass-456!',
            ]),
        ],
    ]);

    $this->seed(UserSeeder::class);

    $ids = User::query()->orderBy('username')->pluck('id', 'username')->all();
    $passwordHashes = User::query()->orderBy('username')->pluck('password', 'username')->all();

    $this->seed(UserSeeder::class);

    expect(User::query()->count())->toBe(2)
        ->and(User::query()->orderBy('username')->pluck('id', 'username')->all())->toBe($ids)
        ->and(User::query()->orderBy('username')->pluck('password', 'username')->all())->toBe($passwordHashes);
});

test('preserves existing two factor settings when the username already exists', function () {
    $existing = User::factory()->withTwoFactor()->create([
        'username' => 'osis.admin',
    ]);

    $twoFactorSecret = $existing->two_factor_secret;
    $recoveryCodes = $existing->two_factor_recovery_codes;
    $confirmedAt = $existing->two_factor_confirmed_at;

    config([
        'seeding.users' => [
            configuredSeedUser(['password' => 'Another-Pass-456!']),
        ],
    ]);

    $this->seed(UserSeeder::class);

    $existing->refresh();

    expect($existing->two_factor_secret)->toBe($twoFactorSecret)
        ->and($existing->two_factor_recovery_codes)->toBe($recoveryCodes)
        ->and($existing->two_factor_confirmed_at->equalTo($confirmedAt))->toBeTrue();
});

test('malformed seed configuration fails with a safe error', function () {
    config(['seeding.invalid' => true]);

    expect(fn () => $this->seed(UserSeeder::class))
        ->toThrow(RuntimeException::class, 'SEED_USERS must be a valid JSON array of user objects.');

    expect(User::query()->count())->toBe(0);
});

test('database seeder invokes user seeder with configured users', function () {
    config(['seeding.users' => [configuredSeedUser()]]);

    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('username', 'osis.admin')->exists())->toBeTrue();
});

test('database seeder creates no users when configuration is empty', function () {
    config(['seeding.users' => []]);

    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe(0)
        ->and(User::query()->whereIn('username', ['admin', 'guest'])->exists())->toBeFalse();
});

test('seeding users are available from cached configuration', function () {
    $cachePath = storage_path('framework/testing/seeding-config-'.Str::random(12).'.php');
    $users = [configuredSeedUser()];

    if (! is_dir(dirname($cachePath))) {
        mkdir(dirname($cachePath), 0755, true);
    }

    $process = new Process(
        [PHP_BINARY, base_path('artisan'), 'config:cache'],
        base_path(),
        [
            'APP_CONFIG_CACHE' => $cachePath,
            'SEED_USERS' => json_encode($users, JSON_THROW_ON_ERROR),
        ],
    );

    try {
        $process->mustRun();

        $cachedConfig = require $cachePath;

        expect($cachedConfig['seeding']['users'])->toBe($users)
            ->and($cachedConfig['seeding']['invalid'])->toBeFalse();
    } finally {
        if (is_file($cachePath)) {
            unlink($cachePath);
        }
    }
});

test('empty string seed env value produces empty valid configuration', function (string $rawValue) {
    $cachePath = storage_path('framework/testing/seeding-config-'.Str::random(12).'.php');

    if (! is_dir(dirname($cachePath))) {
        mkdir(dirname($cachePath), 0755, true);
    }

    $process = new Process(
        [PHP_BINARY, base_path('artisan'), 'config:cache'],
        base_path(),
        [
            'APP_CONFIG_CACHE' => $cachePath,
            'SEED_USERS' => $rawValue,
        ],
    );

    try {
        $process->mustRun();

        $cachedConfig = require $cachePath;

        expect($cachedConfig['seeding']['users'])->toBe([])
            ->and($cachedConfig['seeding']['invalid'])->toBeFalse();
    } finally {
        if (is_file($cachePath)) {
            unlink($cachePath);
        }
    }
})->with([
    'empty string' => '',
    'whitespace only' => '   ',
    'empty json array' => '[]',
]);

test('db seed command provisions configured users and structural slots without printing passwords', function () {
    Storage::fake('public');
    config([
        'seeding.users' => [
            configuredSeedUser(),
            configuredSeedUser([
                'username' => 'osis.user',
                'email' => 'user@example.com',
                'password' => 'Another-Pass-456!',
            ]),
        ],
        'seeding.demo' => false,
    ]);

    $this->artisan('db:seed', [
        '--force' => true,
        '--no-interaction' => true,
    ])
        ->expectsOutputToContain('Seeding database.')
        ->doesntExpectOutputToContain('Strong-Pass-123!')
        ->doesntExpectOutputToContain('Another-Pass-456!')
        ->assertSuccessful();

    $admin = User::query()->where('username', 'osis.admin')->sole();
    $user = User::query()->where('username', 'osis.user')->sole();

    expect(User::query()->count())->toBe(2)
        ->and(Hash::check('Strong-Pass-123!', $admin->password))->toBeTrue()
        ->and(Hash::check('Another-Pass-456!', $user->password))->toBeTrue()
        ->and(HomepageSlot::query()->count())->toBe(2);
});

test('db seed command rerun is idempotent and does not reset existing passwords', function () {
    config([
        'seeding.users' => [configuredSeedUser()],
        'seeding.demo' => false,
    ]);

    $this->artisan('db:seed', [
        '--force' => true,
        '--no-interaction' => true,
    ])->assertSuccessful();

    $existing = User::query()->where('username', 'osis.admin')->sole();
    $originalPassword = $existing->password;
    $originalId = $existing->id;

    config([
        'seeding.users' => [configuredSeedUser([
            'name' => 'Replacement Name',
            'email' => 'replacement@example.com',
            'password' => 'Replacement-Pass-456!',
        ])],
    ]);

    $this->artisan('db:seed', [
        '--force' => true,
        '--no-interaction' => true,
    ])
        ->doesntExpectOutputToContain('Replacement-Pass-456!')
        ->assertSuccessful();

    $existing->refresh();

    expect(User::query()->count())->toBe(1)
        ->and($existing->id)->toBe($originalId)
        ->and($existing->name)->toBe('Admin OSIS')
        ->and($existing->email)->toBe('admin@example.com')
        ->and($existing->password)->toBe($originalPassword)
        ->and(Hash::check('Strong-Pass-123!', $existing->password))->toBeTrue()
        ->and(Hash::check('Replacement-Pass-456!', $existing->password))->toBeFalse();
});

test('db seed command fails safely for invalid configured users without partial writes or secret output', function (bool $invalid, array $users, string $secret) {
    config([
        'seeding.invalid' => $invalid,
        'seeding.users' => $users,
        'seeding.demo' => false,
    ]);

    $output = new BufferedOutput;

    $exitCode = app(ConsoleKernel::class)->handle(
        new ArrayInput([
            'command' => 'db:seed',
            '--force' => true,
            '--no-interaction' => true,
        ]),
        $output,
    );

    $rendered = $output->fetch();

    expect($exitCode)->toBe(1)
        ->and($rendered)->not->toContain($secret);

    if ($invalid) {
        expect($rendered)->toContain('SEED_USERS must be a valid JSON array of user objects.');
    }

    expect(User::query()->count())->toBe(0)
        ->and(HomepageSlot::query()->count())->toBe(0);
})->with([
    'malformed configuration' => [true, [], 'not-printed'],
    'weak password' => [false, [configuredSeedUser(['password' => 'Wk!2345'])], 'Wk!2345'],
    'duplicate usernames' => [false, [
        configuredSeedUser(['username' => 'Admin.One']),
        configuredSeedUser(['username' => 'admin.one', 'email' => 'second@example.com']),
    ], 'Strong-Pass-123!'],
    'duplicate emails' => [false, [
        configuredSeedUser(['username' => 'admin.one']),
        configuredSeedUser(['username' => 'admin.two', 'email' => 'ADMIN@example.com']),
    ], 'Strong-Pass-123!'],
    'partial valid list with weak password' => [false, [
        configuredSeedUser(),
        configuredSeedUser([
            'username' => 'osis.user',
            'email' => 'user@example.com',
            'password' => 'Wk!2345',
        ]),
    ], 'Wk!2345'],
]);

test('malformed top-level seed json is rejected without breaking configuration caching', function (string $rawValue) {
    $cachePath = storage_path('framework/testing/seeding-config-'.Str::random(12).'.php');

    if (! is_dir(dirname($cachePath))) {
        mkdir(dirname($cachePath), 0755, true);
    }

    $process = new Process(
        [PHP_BINARY, base_path('artisan'), 'config:cache'],
        base_path(),
        [
            'APP_CONFIG_CACHE' => $cachePath,
            'SEED_USERS' => $rawValue,
        ],
    );

    try {
        $process->mustRun();

        $cachedConfig = require $cachePath;

        expect($cachedConfig['seeding']['users'])->toBe([])
            ->and($cachedConfig['seeding']['invalid'])->toBeTrue();
    } finally {
        if (is_file($cachePath)) {
            unlink($cachePath);
        }
    }
})->with([
    'invalid json syntax' => '{not-valid-json',
    'empty json object' => '{}',
    'single json object' => '{"username":"osis.admin"}',
    'json number' => '123',
    'json string' => '"admin"',
    'json boolean' => 'true',
]);
