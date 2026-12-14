<?php

use App\Actions\Homepage\ActivateMediaSlot;
use App\Actions\Homepage\ResolveActiveHomepageMedia;
use App\Actions\Media\ResolveImageUrl;
use App\Enums\HomepagePosition;
use App\Models\HomepageMedia;
use App\Models\HomepageSlot;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\HomepageSlotSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    config([
        'seeding.users' => [],
        'seeding.invalid' => false,
        'seeding.demo' => null,
    ]);
});

function withHomepageSlotEnvironment(string $environment, callable $callback): void
{
    $originalEnvironment = app()->environment();
    app()->detectEnvironment(static fn (): string => $environment);

    try {
        $callback();
    } finally {
        app()->detectEnvironment(static fn (): string => (string) $originalEnvironment);
    }
}

function assertLocalPlaceholder(array $payload): void
{
    expect($payload['title'])->toBeNull()
        ->and($payload['image_url'])->toBe(app(ResolveImageUrl::class)->placeholderUrl())
        ->and($payload['is_placeholder'])->toBeTrue();
}

it('seeds exactly one structural row per homepage slot', function () {
    $this->seed(HomepageSlotSeeder::class);
    $this->seed(HomepageSlotSeeder::class);

    expect(HomepageSlot::query()->count())->toBe(2)
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Hero)->count())->toBe(1)
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Banner)->count())->toBe(1)
        ->and(HomepageSlot::query()->whereNotNull('homepage_media_id')->count())->toBe(0)
        ->and(HomepageMedia::query()->count())->toBe(0);
});

it('creates the structural homepage slots in production without demo content', function () {
    Storage::fake('public');
    config(['seeding.demo' => true]);

    withHomepageSlotEnvironment('production', function (): void {
        foreach ([DatabaseSeeder::class, HomepageSlotSeeder::class] as $seeder) {
            $this->artisan('db:seed', [
                '--class' => $seeder,
                '--force' => true,
                '--no-interaction' => true,
            ])->assertSuccessful();
        }
    });

    expect(HomepageSlot::query()->count())->toBe(2)
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Hero)->count())->toBe(1)
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Banner)->count())->toBe(1)
        ->and(HomepageSlot::query()->whereNotNull('homepage_media_id')->count())->toBe(0)
        ->and(HomepageMedia::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

it('keeps the existing active selection and row count when the slot seeder runs again', function () {
    config(['seeding.demo' => false]);

    $this->seed(HomepageSlotSeeder::class);

    $media = HomepageMedia::factory()->hero()->create();
    app(ActivateMediaSlot::class)->handle(HomepagePosition::Hero, $media);

    $this->seed(HomepageSlotSeeder::class);
    $this->seed(HomepageSlotSeeder::class);

    expect(HomepageSlot::query()->count())->toBe(2)
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Hero)->sole()->homepage_media_id)->toBe($media->id)
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Banner)->sole()->homepage_media_id)->toBeNull();
});

it('seeds demo selections once and preserves later activation changes', function () {
    Storage::fake('public');
    config(['seeding.demo' => true]);

    $this->seed(HomepageSlotSeeder::class);

    $bannerMedia = HomepageMedia::query()->where('position', HomepagePosition::Banner)->sole();
    app(ActivateMediaSlot::class)->handle(HomepagePosition::Hero, $bannerMedia);

    $this->seed(HomepageSlotSeeder::class);

    expect(HomepageSlot::query()->count())->toBe(2)
        ->and(HomepageMedia::query()->count())->toBe(2)
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Hero)->sole()->homepage_media_id)->toBe($bannerMedia->id)
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Banner)->sole()->homepage_media_id)->toBe($bannerMedia->id);
});

it('activates homepage media in each slot independently', function () {
    $heroMedia = HomepageMedia::factory()->hero()->create();
    $bannerMedia = HomepageMedia::factory()->banner()->create();
    $action = app(ActivateMediaSlot::class);

    $heroSlot = $action->handle(HomepagePosition::Hero, $heroMedia);
    $bannerSlot = $action->handle(HomepagePosition::Banner, $bannerMedia);

    expect($heroSlot->fresh()->homepage_media_id)->toBe($heroMedia->id)
        ->and($bannerSlot->fresh()->homepage_media_id)->toBe($bannerMedia->id)
        ->and(HomepageSlot::query()->count())->toBe(2);
});

it('replaces the active media in one slot without changing the other slot', function () {
    $originalHero = HomepageMedia::factory()->hero()->create();
    $replacementHero = HomepageMedia::factory()->hero()->create();
    $bannerMedia = HomepageMedia::factory()->banner()->create();
    $action = app(ActivateMediaSlot::class);

    $action->handle(HomepagePosition::Hero, $originalHero);
    $action->handle(HomepagePosition::Banner, $bannerMedia);
    $action->handle(HomepagePosition::Hero, $replacementHero);

    expect(HomepageSlot::query()->where('slot', HomepagePosition::Hero)->sole()->homepage_media_id)->toBe($replacementHero->id)
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Banner)->sole()->homepage_media_id)->toBe($bannerMedia->id);
});

it('is idempotent and skips the write when the same media is activated repeatedly', function () {
    $media = HomepageMedia::factory()->hero()->create();
    $action = app(ActivateMediaSlot::class);

    $slot = $action->handle(HomepagePosition::Hero, $media);
    $firstUpdatedAt = $slot->updated_at;

    $updates = [];

    DB::listen(function ($query) use (&$updates): void {
        if (str_starts_with(strtolower((string) $query->sql), 'update')) {
            $updates[] = $query->sql;
        }
    });

    $repeated = $action->handle(HomepagePosition::Hero, $media);

    expect($repeated->id)->toBe($slot->id)
        ->and($repeated->fresh()->homepage_media_id)->toBe($media->id)
        ->and($repeated->fresh()->updated_at->equalTo($firstUpdatedAt))->toBeTrue()
        ->and($updates)->toBeEmpty()
        ->and(HomepageSlot::query()->count())->toBe(1);
});

it('allows the same media item to fill both homepage slots', function () {
    $media = HomepageMedia::factory()->hero()->create();
    $action = app(ActivateMediaSlot::class);

    $action->handle(HomepagePosition::Hero, $media);
    $action->handle(HomepagePosition::Banner, $media);

    expect(HomepageSlot::query()->where('slot', HomepagePosition::Hero)->sole()->homepage_media_id)->toBe($media->id)
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Banner)->sole()->homepage_media_id)->toBe($media->id)
        ->and($media->slots()->count())->toBe(2);
});

it('rejects invalid slot values and unsaved media records without changing slots', function () {
    $media = HomepageMedia::factory()->hero()->create();
    $action = app(ActivateMediaSlot::class);

    $slot = $action->handle(HomepagePosition::Hero, $media);

    $unsavedMedia = new HomepageMedia([
        'title' => 'Belum Disimpan',
        'position' => HomepagePosition::Banner,
        'image_path' => 'osis/homepage/unsaved.jpg',
    ]);

    expect(fn () => $action->handle('sidebar', $media))->toThrow(TypeError::class)
        ->and(fn () => $action->handle(HomepagePosition::Banner, $unsavedMedia))->toThrow(InvalidArgumentException::class)
        ->and(HomepageSlot::query()->count())->toBe(1)
        ->and($slot->fresh()->homepage_media_id)->toBe($media->id);
});

it('rolls back activation when the surrounding transaction fails', function () {
    $originalMedia = HomepageMedia::factory()->hero()->create();
    $replacementMedia = HomepageMedia::factory()->hero()->create();
    $action = app(ActivateMediaSlot::class);

    $action->handle(HomepagePosition::Hero, $originalMedia);

    try {
        DB::transaction(function () use ($action, $replacementMedia): void {
            $action->handle(HomepagePosition::Hero, $replacementMedia);

            throw new RuntimeException('Simulated activation failure');
        });
    } catch (RuntimeException) {
        // Expected rollback trigger.
    }

    expect(HomepageSlot::query()->where('slot', HomepagePosition::Hero)->sole()->homepage_media_id)->toBe($originalMedia->id);
});

it('clears only the slot references and keeps both slot rows when active media is deleted', function () {
    Storage::fake('public');
    Storage::disk('public')->put('osis/homepage/shared.jpg', 'shared-image-bytes');

    $sharedMedia = HomepageMedia::factory()->hero()->create([
        'image_path' => 'osis/homepage/shared.jpg',
    ]);
    $otherMedia = HomepageMedia::factory()->banner()->create();
    $action = app(ActivateMediaSlot::class);

    $action->handle(HomepagePosition::Hero, $sharedMedia);
    $action->handle(HomepagePosition::Banner, $sharedMedia);

    expect($sharedMedia->delete())->toBeTrue();

    $heroSlot = HomepageSlot::query()->where('slot', HomepagePosition::Hero)->sole();
    $bannerSlot = HomepageSlot::query()->where('slot', HomepagePosition::Banner)->sole();

    expect($heroSlot->homepage_media_id)->toBeNull()
        ->and($bannerSlot->homepage_media_id)->toBeNull()
        ->and(HomepageMedia::query()->whereKey($otherMedia->id)->exists())->toBeTrue()
        ->and(HomepageSlot::query()->count())->toBe(2)
        ->and(Storage::disk('public')->exists('osis/homepage/shared.jpg'))->toBeFalse();
});

it('removes only the deleted homepage media image file', function () {
    Storage::fake('public');
    Storage::disk('public')->put('osis/homepage/deleted.jpg', 'deleted-image-bytes');
    Storage::disk('public')->put('osis/homepage/kept.jpg', 'kept-image-bytes');

    $deletedMedia = HomepageMedia::factory()->hero()->create(['image_path' => 'osis/homepage/deleted.jpg']);
    $keptMedia = HomepageMedia::factory()->banner()->create(['image_path' => 'osis/homepage/kept.jpg']);

    $deletedMedia->delete();

    expect(Storage::disk('public')->exists('osis/homepage/deleted.jpg'))->toBeFalse()
        ->and(Storage::disk('public')->exists('osis/homepage/kept.jpg'))->toBeTrue()
        ->and(HomepageMedia::query()->whereKey($keptMedia->id)->exists())->toBeTrue();
});

it('resolves the active hero and banner media for public props', function () {
    Storage::fake('public');
    Storage::disk('public')->put('osis/homepage/hero.jpg', 'hero-image-bytes');
    Storage::disk('public')->put('osis/homepage/banner.jpg', 'banner-image-bytes');

    $heroMedia = HomepageMedia::factory()->hero()->create([
        'title' => 'Hero Beranda',
        'image_path' => 'osis/homepage/hero.jpg',
    ]);
    $bannerMedia = HomepageMedia::factory()->banner()->create([
        'title' => 'Banner Pengenalan',
        'image_path' => 'osis/homepage/banner.jpg',
    ]);

    $action = app(ActivateMediaSlot::class);
    $action->handle(HomepagePosition::Hero, $heroMedia);
    $action->handle(HomepagePosition::Banner, $bannerMedia);

    $resolved = app(ResolveActiveHomepageMedia::class)->handle();

    expect($resolved['hero']['title'])->toBe('Hero Beranda')
        ->and($resolved['hero']['image_url'])->toBe(Storage::disk('public')->url('osis/homepage/hero.jpg'))
        ->and($resolved['hero']['is_placeholder'])->toBeFalse()
        ->and($resolved['banner']['title'])->toBe('Banner Pengenalan')
        ->and($resolved['banner']['image_url'])->toBe(Storage::disk('public')->url('osis/homepage/banner.jpg'))
        ->and($resolved['banner']['is_placeholder'])->toBeFalse();
});

it('resolves the same media item independently for both slots', function () {
    Storage::fake('public');
    Storage::disk('public')->put('osis/homepage/shared.jpg', 'shared-image-bytes');

    $media = HomepageMedia::factory()->hero()->create([
        'title' => 'Media Bersama',
        'image_path' => 'osis/homepage/shared.jpg',
    ]);

    $action = app(ActivateMediaSlot::class);
    $action->handle(HomepagePosition::Hero, $media);
    $action->handle(HomepagePosition::Banner, $media);

    $resolved = app(ResolveActiveHomepageMedia::class)->handle();

    expect($resolved['hero'])->toBe($resolved['banner'])
        ->and($resolved['hero']['title'])->toBe('Media Bersama')
        ->and($resolved['hero']['image_url'])->toBe(Storage::disk('public')->url('osis/homepage/shared.jpg'));
});

it('falls back to the local placeholder for empty and missing slots', function () {
    $this->seed(HomepageSlotSeeder::class);

    HomepageSlot::query()->where('slot', HomepagePosition::Banner)->delete();

    $resolved = app(ResolveActiveHomepageMedia::class)->handle();

    assertLocalPlaceholder($resolved['hero']);
    assertLocalPlaceholder($resolved['banner']);

    expect(HomepageSlot::query()->count())->toBe(1);
});

it('falls back to the local placeholder when the media file is missing', function () {
    Storage::fake('public');

    $media = HomepageMedia::factory()->hero()->create([
        'image_path' => 'osis/homepage/missing.jpg',
    ]);

    app(ActivateMediaSlot::class)->handle(HomepagePosition::Hero, $media);

    $resolved = app(ResolveActiveHomepageMedia::class)->handle();

    expect($resolved['hero']['title'])->toBe($media->title)
        ->and($resolved['hero']['image_url'])->toBe(app(ResolveImageUrl::class)->placeholderUrl())
        ->and($resolved['hero']['is_placeholder'])->toBeTrue()
        ->and($resolved['hero']['image_url'])->not->toContain('osis/')
        ->and($resolved['banner']['image_url'])->toBe(app(ResolveImageUrl::class)->placeholderUrl());
});

it('does not expose internal media attributes or storage paths in public props', function () {
    Storage::fake('public');
    Storage::disk('public')->put('osis/homepage/hero.jpg', 'hero-image-bytes');

    $media = HomepageMedia::factory()->hero()->create([
        'title' => 'Hero Beranda',
        'image_path' => 'osis/homepage/hero.jpg',
    ]);

    app(ActivateMediaSlot::class)->handle(HomepagePosition::Hero, $media);

    $resolved = app(ResolveActiveHomepageMedia::class)->handle();
    $encoded = json_encode($resolved);

    expect(array_keys($resolved))->toBe(['hero', 'banner'])
        ->and(array_keys($resolved['hero']))->toBe(['title', 'image_url', 'is_placeholder'])
        ->and(array_keys($resolved['banner']))->toBe(['title', 'image_url', 'is_placeholder'])
        ->and($encoded)->not->toContain('osis/homepage')
        ->and($encoded)->not->toContain('image_path')
        ->and($encoded)->not->toContain('created_at');
});

it('resolves both homepage slots with eager loading instead of per-slot queries', function () {
    Storage::fake('public');

    $media = HomepageMedia::factory()->hero()->create();
    $action = app(ActivateMediaSlot::class);
    $action->handle(HomepagePosition::Hero, $media);
    $action->handle(HomepagePosition::Banner, $media);

    DB::flushQueryLog();
    DB::enableQueryLog();

    app(ResolveActiveHomepageMedia::class)->handle();

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($queries)->toHaveCount(2);
});
