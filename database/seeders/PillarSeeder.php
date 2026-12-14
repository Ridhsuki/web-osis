<?php

namespace Database\Seeders;

use App\Models\Pillar;
use Illuminate\Database\Seeder;

class PillarSeeder extends Seeder
{
    /**
     * Seed the prototype OSIS organizational pillars.
     */
    public function run(): void
    {
        if (! DemoContentSeeder::shouldSeed()) {
            return;
        }

        $pillars = [
            [
                'title' => 'Karakter Qur’ani & Adab',
                'description' => 'Menjadikan nilai-nilai Al-Qur’an dan akhlakul karimah sebagai fondasi utama dalam setiap langkah kepemimpinan siswa.',
                'target' => 'demo-pillar-1.jpg',
                'sort_order' => 1,
            ],
            [
                'title' => 'Kemandirian & Kepemimpinan',
                'description' => 'Melatih tanggung jawab, kedisiplinan, dan kemampuan berorganisasi bagi seluruh pengurus ikhwan maupun akhwat.',
                'target' => 'demo-pillar-2.jpg',
                'sort_order' => 2,
            ],
            [
                'title' => 'Prestasi & Kepedulian Sosial',
                'description' => 'Mendorong budaya literasi, inovasi akademik, serta kepekaan berbagi kepada sesama di lingkungan Yogyakarta.',
                'target' => 'demo-pillar-3.jpg',
                'sort_order' => 3,
            ],
        ];

        foreach ($pillars as $pillar) {
            $avatarPath = DemoContentSeeder::copyAssetToPublicDisk(
                'pillar-avatar.jpg',
                Pillar::mediaDirectory(),
                $pillar['target'],
            );

            Pillar::query()->firstOrCreate(
                ['title' => $pillar['title']],
                [
                    'description' => $pillar['description'],
                    'avatar_path' => $avatarPath,
                    'sort_order' => $pillar['sort_order'],
                ],
            );
        }
    }
}
