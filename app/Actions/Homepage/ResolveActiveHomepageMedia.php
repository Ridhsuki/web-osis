<?php

namespace App\Actions\Homepage;

use App\Actions\Media\ResolveImageUrl;
use App\Enums\HomepagePosition;
use App\Models\HomepageMedia;
use App\Models\HomepageSlot;

class ResolveActiveHomepageMedia
{
    public function __construct(private readonly ResolveImageUrl $resolveImageUrl) {}

    /**
     * Resolve the active public homepage media payload for both slots.
     *
     * Empty slots, missing slot rows, and media whose file no longer exists all
     * resolve to the local placeholder image, so public props never expose a
     * broken image URL or an internal storage path.
     *
     * @return array{
     *     hero: array{title: string|null, image_url: string, is_placeholder: bool},
     *     banner: array{title: string|null, image_url: string, is_placeholder: bool}
     * }
     */
    public function handle(): array
    {
        $slots = HomepageSlot::query()
            ->with('homepageMedia')
            ->whereIn('slot', array_map(
                static fn (HomepagePosition $position): string => $position->value,
                HomepagePosition::cases(),
            ))
            ->get()
            ->keyBy(static fn (HomepageSlot $slot): string => $slot->slot->value);

        return [
            HomepagePosition::Hero->value => $this->resolveSlot($slots->get(HomepagePosition::Hero->value)),
            HomepagePosition::Banner->value => $this->resolveSlot($slots->get(HomepagePosition::Banner->value)),
        ];
    }

    /**
     * Build the public payload for a single homepage slot.
     *
     * @return array{title: string|null, image_url: string, is_placeholder: bool}
     */
    private function resolveSlot(?HomepageSlot $slot): array
    {
        $media = $slot?->homepageMedia;
        $placeholderUrl = $this->resolveImageUrl->placeholderUrl();

        if (! $media instanceof HomepageMedia) {
            return [
                'title' => null,
                'image_url' => $placeholderUrl,
                'is_placeholder' => true,
            ];
        }

        $imageUrl = $media->image_url;

        return [
            'title' => $media->title,
            'image_url' => $imageUrl,
            'is_placeholder' => $imageUrl === $placeholderUrl,
        ];
    }
}
