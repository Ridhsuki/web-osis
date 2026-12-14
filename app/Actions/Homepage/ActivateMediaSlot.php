<?php

namespace App\Actions\Homepage;

use App\Enums\HomepagePosition;
use App\Models\HomepageMedia;
use App\Models\HomepageSlot;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ActivateMediaSlot
{
    /**
     * Activate a persisted homepage media item for the given slot.
     *
     * The update runs inside a transaction, only touches the requested slot row,
     * and skips the write when the slot already points at the same media item.
     */
    public function handle(HomepagePosition $slot, HomepageMedia $media): HomepageSlot
    {
        if (! $media->exists) {
            throw new InvalidArgumentException('Homepage media must be persisted before activation.');
        }

        return DB::transaction(function () use ($slot, $media): HomepageSlot {
            $homepageSlot = HomepageSlot::query()->firstOrCreate(['slot' => $slot]);

            if ($homepageSlot->homepage_media_id !== $media->getKey()) {
                $homepageSlot->update(['homepage_media_id' => $media->getKey()]);
            }

            return $homepageSlot;
        });
    }
}
