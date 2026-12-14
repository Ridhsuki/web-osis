<?php

namespace Database\Factories;

use App\Models\NewsArticle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<NewsArticle>
 */
class NewsArticleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $headlines = [
            'Pelantikan Pengurus OSIS SMP Baitul Quran Yogyakarta',
            'Semarak Musabaqah Hifdzil Qur’an dan Festival Literasi',
            'Bakti Sosial Jum’at Berkah untuk Masyarakat Sekitar',
            'Latihan Dasar Kepemimpinan Siswa Pengurus OSIS',
            'Pekan Kreativitas dan Mading Digital Pelajar Yogyakarta',
            'Kajian Remaja Islam dan Pembinaan Karakter Qur’ani',
        ];

        $title = sprintf('%s %s', fake()->randomElement($headlines), fake()->unique()->numerify('###'));

        $paragraphs = [
            'SMP Baitul Quran Yogyakarta menyelenggarakan rangkaian kegiatan pembinaan pelajar bersama pengurus OSIS untuk menumbuhkan kedisiplinan, akhlak mulia, dan semangat kebersamaan di lingkungan sekolah.',
            'Kegiatan ini diikuti secara antusias oleh perwakilan siswa dari seluruh kelas dan didampingi oleh pembina OSIS agar nilai karakter Qur’ani serta kepemimpinan dapat diterapkan dalam keseharian.',
        ];

        return [
            'title' => $title,
            'slug' => Str::limit(Str::slug($title), 175, '').'-'.fake()->unique()->numberBetween(1, 99999),
            'content' => implode("\n\n", $paragraphs),
            'image_path' => null,
            'published_date' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
        ];
    }

    /**
     * Assign a managed relative image path on the public disk.
     */
    public function withImage(?string $path = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'image_path' => $path ?? NewsArticle::mediaDirectory()->directory().'/'.Str::uuid()->toString().'.jpg',
        ]);
    }

    /**
     * Clear the article cover image path.
     */
    public function withoutImage(): static
    {
        return $this->state(fn (array $attributes): array => [
            'image_path' => null,
        ]);
    }
}
