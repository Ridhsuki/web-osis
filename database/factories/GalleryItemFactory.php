<?php

namespace Database\Factories;

use App\Models\GalleryItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GalleryItem>
 */
class GalleryItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $titles = [
            'Upacara Pelantikan Pengurus OSIS',
            'Rapat Kerja dan Musyawarah Program',
            'Kegiatan Tasmi’ dan Kajian Keislaman',
            'Aksi Sosial Jum’at Berkah Yogyakarta',
            'Pelatihan Kepemimpinan dan Public Speaking',
            'Pekan Kreativitas dan Literasi Siswa',
        ];

        $descriptions = [
            'Dokumentasi kebersamaan pengurus OSIS SMP Baitul Quran Yogyakarta dalam agenda pembinaan karakter dan kepemimpinan siswa.',
            'Momen kolaborasi siswa dan pembina dalam menyiapkan program kerja tahunan yang bermanfaat bagi warga sekolah.',
            'Suasana khidmat kegiatan sekolah yang menumbuhkan kecintaan terhadap Al-Qur’an dan kepedulian sosial.',
        ];

        return [
            'title' => sprintf('%s %d', fake()->randomElement($titles), fake()->numberBetween(1, 999)),
            'image_path' => GalleryItem::mediaDirectory()->directory().'/'.Str::uuid()->toString().'.jpg',
            'description' => fake()->randomElement($descriptions),
        ];
    }
}
