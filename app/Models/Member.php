<?php

namespace App\Models;

use App\Enums\Gender;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $division_id
 * @property string $name
 * @property Gender $gender
 * @property string|null $photo_path
 * @property string $vision_mission
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Division $division
 */
#[Fillable(['division_id', 'name', 'gender', 'photo_path', 'vision_mission'])]
class Member extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'division_id' => 'integer',
            'gender' => Gender::class,
        ];
    }

    /**
     * Get the division this member belongs to.
     *
     * @return BelongsTo<Division, $this>
     */
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }
}
