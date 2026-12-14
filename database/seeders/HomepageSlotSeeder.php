<?php

namespace Database\Seeders;

use App\Enums\HomepagePosition;
use App\Models\HomepageMedia;
use App\Models\HomepageSlot;
use Illuminate\Database\Seeder;

class HomepageSlotSeeder extends Seeder
{
    /**
     * Ensure both structural homepage slots exist, seeding prototype demo selections when demo seeding is active.
     *
     * The two slot rows are required application data, so they are created in every
     * environment. Existing slot selections are never overwritten on a rerun.
     */
    public function run(): void
    {
        $mediaByPosition = DemoContentSeeder::shouldSeed() ? $this->firstMediaByPosition() : [];

        foreach (HomepagePosition::cases() as $position) {
            $media = $mediaByPosition[$position->value] ?? null;

            HomepageSlot::query()->firstOrCreate(
                ['slot' => $position],
                ['homepage_media_id' => $media?->getKey()],
            );
        }
    }

    /**
     * Get the first seeded homepage media item per position, seeding the demo library when needed.
     *
     * @return array<string, HomepageMedia>
     */
    private function firstMediaByPosition(): array
    {
        $mediaByPosition = $this->mediaByPosition();

        if (! isset($mediaByPosition[HomepagePosition::Hero->value], $mediaByPosition[HomepagePosition::Banner->value])) {
            $this->call(HomepageMediaSeeder::class);

            $mediaByPosition = $this->mediaByPosition();
        }

        return $mediaByPosition;
    }

    /**
     * Get the oldest homepage media item per position.
     *
     * @return array<string, HomepageMedia>
     */
    private function mediaByPosition(): array
    {
        $mediaByPosition = [];

        foreach (HomepageMedia::query()->orderBy('id')->get() as $media) {
            $mediaByPosition[$media->position->value] ??= $media;
        }

        return $mediaByPosition;
    }
}
