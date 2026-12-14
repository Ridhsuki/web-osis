<?php

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('boots on the configured database driver', function () {
    $connection = DB::connection();

    expect(config('database.default'))->toBeIn(['mysql', 'sqlite'])
        ->and($connection->getDriverName())->toBe(config('database.connections.'.config('database.default').'.driver'))
        ->and((int) DB::scalar('select 1'))->toBe(1);
});

it('defines portable mysql and sqlite connections', function () {
    expect(config('database.connections.mysql.driver'))->toBe('mysql')
        ->and(config('database.connections.mysql.charset'))->toBe('utf8mb4')
        ->and(config('database.connections.mysql.collation'))->toBe('utf8mb4_unicode_ci')
        ->and(config('database.connections.sqlite.driver'))->toBe('sqlite');
});

it('runs the application migrations with username schema', function () {
    foreach (['migrations', 'users', 'password_reset_tokens', 'sessions', 'cache', 'jobs'] as $table) {
        expect(Schema::hasTable($table))->toBeTrue();
    }

    expect(Schema::hasColumn('users', 'username'))->toBeTrue()
        ->and(Schema::hasColumn('users', 'email'))->toBeTrue()
        ->and(Schema::hasColumn('users', 'email_verified_at'))->toBeFalse()
        ->and(Schema::hasColumn('users', 'two_factor_confirmed_at'))->toBeTrue();

    $columns = collect(Schema::getColumns('users'))->keyBy('name');

    expect($columns['username']['nullable'])->toBeFalse()
        ->and($columns['email']['nullable'])->toBeTrue();
});

it('removes the passkeys table with the forward migration', function () {
    expect(Schema::hasTable('passkeys'))->toBeFalse()
        ->and(DB::table('migrations')->where('migration', '2026_12_12_000000_drop_passkeys_table')->exists())->toBeTrue();
});

it('preserves unrelated tables when passkeys are removed', function () {
    $user = User::factory()->create();

    expect(Schema::hasTable('users'))->toBeTrue()
        ->and(Schema::hasTable('sessions'))->toBeTrue()
        ->and(Schema::hasTable('password_reset_tokens'))->toBeTrue()
        ->and(Schema::hasTable('cache'))->toBeTrue()
        ->and(Schema::hasTable('jobs'))->toBeTrue()
        ->and(User::query()->whereKey($user->id)->exists())->toBeTrue();
});

it('enforces unique constraints for username and non-null email while allowing multiple null emails', function () {
    User::factory()->create([
        'username' => 'duplicate.user',
        'email' => 'duplicate@example.com',
    ]);

    expect(fn () => User::factory()->create(['username' => 'Duplicate.User']))
        ->toThrow(QueryException::class);

    expect(fn () => User::factory()->create(['email' => 'Duplicate@example.com']))
        ->toThrow(QueryException::class);

    $firstWithoutEmail = User::factory()->withoutEmail()->create(['username' => 'no.email.one']);
    $secondWithoutEmail = User::factory()->withoutEmail()->create(['username' => 'no.email.two']);

    expect($firstWithoutEmail->email)->toBeNull()
        ->and($secondWithoutEmail->email)->toBeNull();
});

it('seeds users from seeding configuration with UserSeeder', function () {
    config([
        'seeding.users' => [[
            'name' => 'Database Admin',
            'username' => 'db.admin',
            'email' => null,
            'password' => 'Strong-Pass-123!',
        ]],
        'seeding.invalid' => false,
    ]);

    $this->seed(UserSeeder::class);

    $admin = User::query()->where('username', 'db.admin')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->email)->toBeNull();
});

it('backfills deterministic collision-safe usernames for existing users and removes email_verified_at', function () {
    config([
        'database.connections.migration_sqlite' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
    ]);

    $originalDefault = config('database.default');
    $allMigrationFiles = glob(database_path('migrations/*.php'));
    sort($allMigrationFiles);
    $usernameMigrationName = '2026_12_12_133315_update_users_table_for_username_authentication.php';
    $usernameMigrationFile = database_path('migrations/'.$usernameMigrationName);
    $migrationFiles = array_values(array_filter(
        $allMigrationFiles,
        fn (string $file): bool => basename($file) < $usernameMigrationName,
    ));

    try {
        DB::setDefaultConnection('migration_sqlite');

        foreach ($migrationFiles as $file) {
            (require $file)->up();
        }

        DB::table('users')->insert([
            [
                'name' => 'Admin Utama',
                'email' => 'Admin@sekolah.sch.id',
                'email_verified_at' => now(),
                'password' => 'hashed-secret',
            ],
            [
                'name' => 'Admin Kedua',
                'email' => 'admin@example.com',
                'email_verified_at' => null,
                'password' => 'hashed-secret',
            ],
            [
                'name' => 'Short Local',
                'email' => 'a@b.id',
                'email_verified_at' => null,
                'password' => 'hashed-secret',
            ],
            [
                'name' => 'Long Name',
                'email' => str_repeat('longname_', 7).'@example.com',
                'email_verified_at' => null,
                'password' => 'hashed-secret',
            ],
            [
                'name' => '!!!',
                'email' => '+++@example.com',
                'email_verified_at' => null,
                'password' => 'hashed-secret',
            ],
        ]);

        $migration = require $usernameMigrationFile;
        $migration->up();

        $rows = DB::connection('migration_sqlite')
            ->table('users')
            ->orderBy('id')
            ->get();

        expect($rows)->toHaveCount(5)
            ->and($rows[0]->username)->toBe('admin')
            ->and($rows[1]->username)->toBe('admin-2')
            ->and($rows[2]->username)->toBe('a-3')
            ->and(strlen($rows[3]->username))->toBeLessThanOrEqual(50)
            ->and($rows[4]->username)->toBe('user-5');

        foreach ($rows as $row) {
            expect($row->username)->toMatch('/^[a-z0-9._-]+$/')
                ->and(strlen($row->username))->toBeGreaterThanOrEqual(3)
                ->and(strlen($row->username))->toBeLessThanOrEqual(50);
        }

        expect(Schema::connection('migration_sqlite')->hasColumn('users', 'email_verified_at'))->toBeFalse()
            ->and(Schema::connection('migration_sqlite')->hasColumn('users', 'username'))->toBeTrue();

        expect(fn () => DB::connection('migration_sqlite')->table('users')->insert([
            'name' => 'Duplicate',
            'username' => 'admin',
            'email' => null,
            'password' => 'hashed-secret',
        ]))->toThrow(QueryException::class);

        $migration->down();

        expect(Schema::connection('migration_sqlite')->hasColumn('users', 'email_verified_at'))->toBeTrue()
            ->and(Schema::connection('migration_sqlite')->hasColumn('users', 'username'))->toBeFalse();
    } finally {
        DB::setDefaultConnection($originalDefault);
        DB::purge('migration_sqlite');
    }
});
