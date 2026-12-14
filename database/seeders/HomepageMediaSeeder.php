<?php

namespace Database\Seeders;

use App\Enums\HomepagePosition;
use App\Models\HomepageMedia;
use Illuminate\Database\Seeder;

class HomepageMediaSeeder extends Seeder
{
    /**
     * Seed the prototype homepage media library items.
     */
    public function run(): void
    {
        if (! DemoContentSeeder::shouldSeed()) {
            return;
        }

        $items = [
            [
                'title' => 'Foto Utama Hero (Default)',
                'position' => HomepagePosition::Hero,
                'asset' => 'homepage-hero.jpg',
                'target' => 'demo-hero-default.jpg',
            ],
            [
                'title' => 'Foto Banner Pengenalan (Default)',
                'position' => HomepagePosition::Banner,
                'asset' => 'homepage-banner.jpg',
                'target' => 'demo-banner-default.jpg',
            ],
        ];

        foreach ($items as $item) {
            $imagePath = DemoContentSeeder::copyAssetToPublicDisk(
                $item['asset'],
                HomepageMedia::mediaDirectory(),
                $item['target'],
            );

            HomepageMedia::query()->firstOrCreate(
                [
                    'title' => $item['title'],
                    'position' => $item['position'],
                ],
                [
                    'image_path' => $imagePath,
                ],
            );
        }
    }
}
