<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\DivisionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $name_key
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, Member> $members
 */
#[Fillable(['name', 'sort_order'])]
#[Hidden(['name_key'])]
class Division extends Model
{
    /** @use HasFactory<DivisionFactory> */
    use HasFactory;

    /**
     * Keep the normalized uniqueness key synchronized with the division name on save.
     */
    protected static function booted(): void
    {
        static::saving(function (self $division): void {
            $name = $division->getAttribute('name');

            if (is_string($name)) {
                $trimmed = trim($name);
                $division->attributes['name'] = $trimmed;
                $division->attributes['name_key'] = self::normalizeNameKey($trimmed);
            }
        });
    }

    /**
     * Normalize a division name into a deterministic case-insensitive uniqueness key.
     */
    public static function normalizeNameKey(string $name): string
    {
        return Str::lower(trim($name));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * Trim leading and trailing whitespace from the display name and derive its uniqueness key.
     *
     * @return Attribute<string, array{name: string, name_key: string}>
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            set: function (string $value): array {
                $trimmed = trim($value);

                return [
                    'name' => $trimmed,
                    'name_key' => self::normalizeNameKey($trimmed),
                ];
            },
        );
    }

    /**
     * Get the members belonging to this division.
     *
     * @return HasMany<Member, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }
}
