<?php

namespace Database\Factories;

use App\Enums\HomepagePosition;
use App\Models\HomepageMedia;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<HomepageMedia>
 */
class HomepageMediaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $position = fake()->randomElement(HomepagePosition::cases());

        return [
            'title' => fn (array $attributes): string => match ($this->resolvePosition($attributes['position'] ?? $position)) {
                HomepagePosition::Hero => 'Foto Utama Hero Beranda '.fake()->numberBetween(1, 99),
                HomepagePosition::Banner => 'Foto Banner Pengenalan '.fake()->numberBetween(1, 99),
            },
            'position' => $position,
            'image_path' => HomepageMedia::mediaDirectory()->directory().'/'.Str::uuid()->toString().'.jpg',
        ];
    }

    /**
     * Configure the media item for the hero position.
     */
    public function hero(): static
    {
        return $this->state(fn (array $attributes): array => [
            'position' => HomepagePosition::Hero,
        ]);
    }

    /**
     * Configure the media item for the banner position.
     */
    public function banner(): static
    {
        return $this->state(fn (array $attributes): array => [
            'position' => HomepagePosition::Banner,
        ]);
    }

    private function resolvePosition(mixed $value): HomepagePosition
    {
        return $value instanceof HomepagePosition
            ? $value
            : HomepagePosition::from((string) $value);
    }
}
