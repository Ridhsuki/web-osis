<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 50)->nullable()->after('name');
        });

        $this->backfillUsernames();

        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 50)->nullable(false)->unique()->change();
            $table->string('email')->nullable()->change();
            $table->dropColumn('email_verified_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * Note: reversing `email` to non-null requires that no user rows have a
     * NULL email address, and any backfilled usernames cannot be restored.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['username']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('username');
            $table->timestamp('email_verified_at')->nullable()->after('email');
            $table->string('email')->nullable(false)->change();
        });
    }

    /**
     * Deterministically backfill missing usernames for existing users.
     */
    private function backfillUsernames(): void
    {
        /** @var array<string, bool> $usedUsernames */
        $usedUsernames = [];

        DB::table('users')
            ->whereNotNull('username')
            ->pluck('username')
            ->each(function (mixed $username) use (&$usedUsernames): void {
                if (is_string($username) && $username !== '') {
                    $usedUsernames[Str::lower($username)] = true;
                }
            });

        DB::table('users')
            ->select(['id', 'name', 'email'])
            ->whereNull('username')
            ->orderBy('id')
            ->chunkById(100, function ($users) use (&$usedUsernames): void {
                foreach ($users as $user) {
                    $candidate = $this->generateUniqueUsername(
                        id: (int) $user->id,
                        name: is_string($user->name) ? $user->name : '',
                        email: is_string($user->email) ? $user->email : null,
                        usedUsernames: $usedUsernames,
                    );

                    DB::table('users')
                        ->where('id', $user->id)
                        ->update(['username' => $candidate]);

                    $usedUsernames[$candidate] = true;
                }
            });
    }

    /**
     * Derive a normalized, collision-free username matching ^[a-z0-9._-]+$ (3-50 chars).
     *
     * Rule: use the email local-part if present and valid after normalization,
     * falling back to the user's name, then "user-{id}". Resolve collisions
     * with a deterministic numeric suffix ("-2", "-3", ...).
     *
     * @param  array<string, bool>  $usedUsernames
     */
    private function generateUniqueUsername(int $id, string $name, ?string $email, array $usedUsernames): string
    {
        $emailLocalPart = is_string($email) && trim($email) !== ''
            ? (Str::contains($email, '@') ? Str::before($email, '@') : $email)
            : '';

        $base = $this->normalizeCandidate($emailLocalPart);

        if ($base === '') {
            $base = $this->normalizeCandidate($name);
        }

        if ($base === '') {
            $base = 'user-'.$id;
        }

        if (strlen($base) < 3) {
            $base .= '-'.$id;
        }

        if (strlen($base) < 3) {
            $base = str_pad($base, 3, '0');
        }

        $base = substr($base, 0, 50);
        $candidate = $base;
        $suffixNumber = 2;

        while (isset($usedUsernames[$candidate])) {
            $suffix = '-'.$suffixNumber;
            $prefixLength = max(1, 50 - strlen($suffix));
            $candidate = substr($base, 0, $prefixLength).$suffix;

            if (strlen($candidate) < 3) {
                $candidate = str_pad($candidate, 3, '0');
            }

            $suffixNumber++;
        }

        return $candidate;
    }

    /**
     * Normalize raw text to lowercase allowed username characters.
     */
    private function normalizeCandidate(string $value): string
    {
        $ascii = Str::lower(Str::ascii($value));
        $cleaned = (string) preg_replace('/[^a-z0-9._-]+/', '-', $ascii);
        $collapsed = (string) preg_replace('/-{2,}/', '-', $cleaned);

        return trim($collapsed, '._-');
    }
};
