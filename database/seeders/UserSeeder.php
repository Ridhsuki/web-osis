<?php

namespace Database\Seeders;

use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class UserSeeder extends Seeder
{
    use ProfileValidationRules;

    /**
     * Seed the application's users from environment configuration.
     */
    public function run(): void
    {
        if (config('seeding.invalid') === true) {
            throw new RuntimeException('SEED_USERS must be a valid JSON array of user objects.');
        }

        $configuredUsers = config('seeding.users', []);

        if ($configuredUsers === null || $configuredUsers === []) {
            return;
        }

        if (! is_array($configuredUsers) || ! array_is_list($configuredUsers)) {
            throw new RuntimeException('SEED_USERS must be a valid JSON array of user objects.');
        }

        $users = $this->normalizeUsers($configuredUsers);

        $this->validateUsers($users);

        DB::transaction(function () use ($users): void {
            foreach ($users as $user) {
                User::query()->firstOrCreate(
                    ['username' => (string) $user['username']],
                    [
                        'name' => (string) $user['name'],
                        'email' => $user['email'] === null ? null : (string) $user['email'],
                        'password' => Hash::make((string) $user['password']),
                    ],
                );
            }
        });
    }

    /**
     * Normalize configured user attributes before validation.
     *
     * @param  array<int, mixed>  $users
     * @return array<int, mixed>
     */
    private function normalizeUsers(array $users): array
    {
        foreach ($users as $index => $user) {
            if (! is_array($user)) {
                continue;
            }

            $username = $user['username'] ?? null;

            if (is_string($username)) {
                $username = Str::lower(trim($username));
            }

            $email = $user['email'] ?? null;

            if (is_string($email)) {
                $email = Str::lower(trim($email));
                $email = $email === '' ? null : $email;
            }

            $name = $user['name'] ?? null;

            if ($name === null || (is_string($name) && trim($name) === '')) {
                $name = is_string($username) ? $username : null;
            } elseif (is_string($name)) {
                $name = trim($name);
            }

            $users[$index] = [
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'password' => $user['password'] ?? null,
            ];
        }

        return $users;
    }

    /**
     * Validate the complete configured user list before writing anything.
     *
     * @param  array<int, mixed>  $users
     */
    private function validateUsers(array $users): void
    {
        $this->assertUniqueConfiguredValues($users);

        $existingUsers = $this->existingUsers($users);

        $rules = [
            'users' => ['array'],
        ];

        foreach ($users as $index => $user) {
            $existingUser = is_array($user) && is_string($user['username'] ?? null)
                ? $existingUsers->get($user['username'])
                : null;

            $rules["users.{$index}"] = ['array'];
            $rules["users.{$index}.name"] = $this->nameRules();
            $rules["users.{$index}.username"] = $this->usernameRules($existingUser?->id);
            $rules["users.{$index}.email"] = $this->emailRules($existingUser?->id);
            $rules["users.{$index}.password"] = ['required', 'string', Password::defaults()];
        }

        Validator::make(['users' => $users], $rules)->validate();
    }

    /**
     * Reject duplicate usernames and non-null email addresses within the configured list.
     *
     * @param  array<int, mixed>  $users
     */
    private function assertUniqueConfiguredValues(array $users): void
    {
        $usernames = [];
        $emails = [];

        foreach ($users as $index => $user) {
            if (! is_array($user)) {
                continue;
            }

            $username = $user['username'] ?? null;

            if (is_string($username)) {
                if (isset($usernames[$username])) {
                    throw ValidationException::withMessages([
                        "users.{$index}.username" => 'The configured usernames must be unique.',
                    ]);
                }

                $usernames[$username] = true;
            }

            $email = $user['email'] ?? null;

            if (is_string($email)) {
                if (isset($emails[$email])) {
                    throw ValidationException::withMessages([
                        "users.{$index}.email" => 'The configured email addresses must be unique.',
                    ]);
                }

                $emails[$email] = true;
            }
        }
    }

    /**
     * Get existing users keyed by their normalized username.
     *
     * @param  array<int, mixed>  $users
     * @return Collection<string, User>
     */
    private function existingUsers(array $users): Collection
    {
        $usernames = [];

        foreach ($users as $user) {
            if (is_array($user) && is_string($user['username'] ?? null)) {
                $usernames[] = $user['username'];
            }
        }

        return User::query()
            ->whereIn('username', $usernames)
            ->get()
            ->keyBy('username');
    }
}
