<?php

namespace Database\Seeders;

use App\Enums\HomepagePosition;
use App\Models\HomepageMedia;
use App\Models\HomepageSlot;
use Illuminate\Database\Seeder;

class HomepageSlotSeeder extends Seeder
{
    /**
     * Seed the active homepage hero and banner slots using seeded homepage media items.
     */
    public function run(): void
    {
        if (! DemoContentSeeder::shouldSeed()) {
            return;
        }

        $mediaByPosition = HomepageMedia::query()
            ->orderBy('id')
            ->get()
            ->groupBy(fn (HomepageMedia $media): string => $media->position->value);

        if (! $mediaByPosition->has(HomepagePosition::Hero->value) || ! $mediaByPosition->has(HomepagePosition::Banner->value)) {
            $this->call(HomepageMediaSeeder::class);

            $mediaByPosition = HomepageMedia::query()
                ->orderBy('id')
                ->get()
                ->groupBy(fn (HomepageMedia $media): string => $media->position->value);
        }

        foreach (HomepagePosition::cases() as $position) {
            /** @var HomepageMedia|null $media */
            $media = $mediaByPosition->get($position->value)?->first();

            HomepageSlot::query()->firstOrCreate(
                ['slot' => $position],
                ['homepage_media_id' => $media?->id],
            );
        }
    }
}
