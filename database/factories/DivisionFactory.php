<?php

namespace Database\Factories;

use App\Models\Division;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Division>
 */
class DivisionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $topics = [
            'Badan Pengurus Harian',
            'Keagamaan dan Tahfidz',
            'Pendidikan dan Literasi',
            'Humas dan Media',
            'Kewirausahaan dan Kemandirian',
            'Olahraga dan Kesehatan',
            'Seni dan Budaya Islami',
            'Kepedulian Sosial',
        ];

        return [
            'name' => sprintf('Divisi %s %d', fake()->randomElement($topics), fake()->unique()->numberBetween(1, 99999)),
            'sort_order' => fake()->numberBetween(1, 20),
        ];
    }
}
