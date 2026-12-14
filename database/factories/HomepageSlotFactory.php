<?php

namespace Database\Factories;

use App\Enums\HomepagePosition;
use App\Models\HomepageMedia;
use App\Models\HomepageSlot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HomepageSlot>
 */
class HomepageSlotFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slot' => fake()->randomElement(HomepagePosition::cases()),
            'homepage_media_id' => HomepageMedia::factory(),
        ];
    }

    /**
     * Configure the slot as the hero slot.
     */
    public function hero(): static
    {
        return $this->state(fn (array $attributes): array => [
            'slot' => HomepagePosition::Hero,
        ]);
    }

    /**
     * Configure the slot as the banner slot.
     */
    public function banner(): static
    {
        return $this->state(fn (array $attributes): array => [
            'slot' => HomepagePosition::Banner,
        ]);
    }

    /**
     * Leave the homepage slot unassigned.
     */
    public function empty(): static
    {
        return $this->state(fn (array $attributes): array => [
            'homepage_media_id' => null,
        ]);
    }
}
