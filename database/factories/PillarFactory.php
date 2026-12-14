<?php

namespace Database\Factories;

use App\Models\Pillar;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Pillar>
 */
class PillarFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $pillars = [
            [
                'title' => 'Karakter Qur’ani & Adab',
                'description' => 'Menjadikan nilai-nilai Al-Qur’an dan akhlakul karimah sebagai fondasi utama dalam setiap langkah kepemimpinan siswa.',
            ],
            [
                'title' => 'Kemandirian & Kepemimpinan',
                'description' => 'Melatih tanggung jawab, kedisiplinan, dan kemampuan berorganisasi bagi seluruh pengurus ikhwan maupun akhwat.',
            ],
            [
                'title' => 'Prestasi & Kepedulian Sosial',
                'description' => 'Mendorong budaya literasi, inovasi akademik, serta kepekaan berbagi kepada sesama di lingkungan Yogyakarta.',
            ],
        ];

        $selected = fake()->randomElement($pillars);

        return [
            'title' => $selected['title'],
            'description' => $selected['description'],
            'avatar_path' => null,
            'sort_order' => fake()->numberBetween(1, 10),
        ];
    }

    /**
     * Assign a managed relative avatar path on the public disk.
     */
    public function withAvatar(?string $path = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'avatar_path' => $path ?? Pillar::mediaDirectory()->directory().'/'.Str::uuid()->toString().'.jpg',
        ]);
    }

    /**
     * Clear the pillar avatar path.
     */
    public function withoutAvatar(): static
    {
        return $this->state(fn (array $attributes): array => [
            'avatar_path' => null,
        ]);
    }
}
