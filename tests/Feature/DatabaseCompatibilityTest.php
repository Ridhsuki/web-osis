<?php

use App\Models\User;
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

it('runs the application migrations', function () {
    foreach (['migrations', 'users', 'password_reset_tokens', 'sessions', 'cache', 'jobs', 'passkeys'] as $table) {
        expect(Schema::hasTable($table))->toBeTrue();
    }

    expect(Schema::hasColumn('users', 'two_factor_confirmed_at'))->toBeTrue();
});

it('enforces unique constraints', function () {
    User::factory()->create(['email' => 'duplicate@example.com']);

    expect(fn () => User::factory()->create(['email' => 'duplicate@example.com']))
        ->toThrow(QueryException::class);
});

it('enforces foreign keys on the active driver', function () {
    if (DB::connection()->getDriverName() === 'sqlite') {
        expect((int) DB::scalar('pragma foreign_keys'))->toBe(1);
    }

    expect(fn () => DB::table('passkeys')->insert([
        'user_id' => 999999,
        'name' => 'orphan',
        'credential_id' => 'orphan-credential',
        'credential' => json_encode(['id' => 'orphan-credential']),
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('cascades passkey deletion with its user', function () {
    $user = User::factory()->create();

    DB::table('passkeys')->insert([
        'user_id' => $user->id,
        'name' => 'laptop',
        'credential_id' => 'credential-'.$user->id,
        'credential' => json_encode(['id' => 'credential-'.$user->id]),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $user->delete();

    expect(DB::table('passkeys')->where('user_id', $user->id)->count())->toBe(0);
});
