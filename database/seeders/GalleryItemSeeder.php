<?php

namespace Database\Seeders;

use App\Models\GalleryItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class GalleryItemSeeder extends Seeder
{
    /**
     * Seed the prototype OSIS gallery items.
     */
    public function run(): void
    {
        if (! DemoContentSeeder::shouldSeed()) {
            return;
        }

        $items = [
            [
                'title' => 'Upacara Pelantikan Pengurus OSIS',
                'target' => 'demo-gallery-1.jpg',
                'description' => 'Momen pengukuhan pengurus OSIS SMP Baitul Quran Yogyakarta masa bakti 2026/2027 bersama kepala sekolah dan pembina.',
                'timestamp' => '2026-02-24 12:00:00',
            ],
            [
                'title' => 'Rapat Kerja & Musyawarah Program',
                'target' => 'demo-gallery-2.jpg',
                'description' => 'Musyawarah penyusunan kalender program kerja tahunan oleh Badan Pengurus Harian dan koordinator divisi.',
                'timestamp' => '2026-02-18 14:20:00',
            ],
            [
                'title' => 'Kegiatan Tasmi’ & Kajian Keislaman',
                'target' => 'demo-gallery-3.jpg',
                'description' => 'Suasana kebersamaan siswa dalam kegiatan pembinaan karakter Qur’ani dan murojaah hafalan bersama.',
                'timestamp' => '2026-02-10 09:10:00',
            ],
            [
                'title' => 'Aksi Sosial Jum’at Berkah Yogyakarta',
                'target' => 'demo-gallery-4.jpg',
                'description' => 'Penyaluran paket bantuan sosial oleh pengurus OSIS SMP Baitul Quran Yogyakarta kepada masyarakat sekitar.',
                'timestamp' => '2026-02-02 16:00:00',
            ],
            [
                'title' => 'Pelatihan Kepemimpinan & Public Speaking',
                'target' => 'demo-gallery-5.jpg',
                'description' => 'Sesi diskusi interaktif dan latihan berbicara di depan umum pada rangkaian LDKS SMP Baitul Quran Yogyakarta.',
                'timestamp' => '2026-01-25 15:00:00',
            ],
            [
                'title' => 'Pekan Kreativitas & Literasi Siswa',
                'target' => 'demo-gallery-6.jpg',
                'description' => 'Pameran karya literasi, kaligrafi, dan prestasi akademik siswa yang diinisiasi oleh OSIS SMP Baitul Quran Yogyakarta.',
                'timestamp' => '2026-01-19 11:30:00',
            ],
        ];

        foreach ($items as $item) {
            $imagePath = DemoContentSeeder::copyAssetToPublicDisk(
                'gallery-photo.jpg',
                GalleryItem::mediaDirectory(),
                $item['target'],
            );

            $existing = GalleryItem::query()->where('title', $item['title'])->first();

            if ($existing === null) {
                $timestamp = CarbonImmutable::parse($item['timestamp']);

                $record = new GalleryItem([
                    'title' => $item['title'],
                    'image_path' => $imagePath,
                    'description' => $item['description'],
                ]);
                $record->created_at = $timestamp;
                $record->updated_at = $timestamp;
                $record->save();
            }
        }
    }
}
