<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Homepage\ActivateMediaSlot;
use App\Actions\Media\CopyImage;
use App\Actions\Media\DeleteImage;
use App\Actions\Media\ResolveImageUrl;
use App\Actions\Media\StoreImage;
use App\Enums\HomepagePosition;
use App\Enums\MediaDirectory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ActivateHomepageMediaRequest;
use App\Http\Requests\Admin\StoreHomepageMediaRequest;
use App\Http\Requests\Admin\UpdateHomepageMediaRequest;
use App\Models\GalleryItem;
use App\Models\HomepageMedia;
use App\Models\HomepageSlot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Throwable;

class HomepageMediaController extends Controller
{
    private const int PER_PAGE = 12;

    /**
     * Display the active Hero/Banner slot previews, paginated media library, and gallery picker.
     */
    public function index(ResolveImageUrl $resolveImageUrl): Response|RedirectResponse
    {
        $slots = HomepageSlot::query()
            ->with('homepageMedia')
            ->whereIn('slot', array_map(
                static fn (HomepagePosition $position): string => $position->value,
                HomepagePosition::cases(),
            ))
            ->get()
            ->keyBy(static fn (HomepageSlot $slot): string => $slot->slot->value);

        $items = HomepageMedia::query()
            ->select(['id', 'title', 'position', 'image_path', 'created_at'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        if ($items->currentPage() > $items->lastPage()) {
            return to_route(
                'admin.homepage-media.index',
                $items->lastPage() > 1 ? ['page' => $items->lastPage()] : [],
            );
        }

        $placeholderUrl = $resolveImageUrl->placeholderUrl();
        $slotPayloads = [
            HomepagePosition::Hero->value => $this->formatSlotPayload(
                HomepagePosition::Hero,
                $slots->get(HomepagePosition::Hero->value),
                $placeholderUrl,
            ),
            HomepagePosition::Banner->value => $this->formatSlotPayload(
                HomepagePosition::Banner,
                $slots->get(HomepagePosition::Banner->value),
                $placeholderUrl,
            ),
        ];

        $activeHeroId = $slotPayloads[HomepagePosition::Hero->value]['media_id'];
        $activeBannerId = $slotPayloads[HomepagePosition::Banner->value]['media_id'];

        $links = $items->linkCollection()->values();
        $lastLinkIndex = $links->count() - 1;

        $galleryItems = GalleryItem::query()
            ->whereNotNull('image_path')
            ->where('image_path', '!=', '')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['id', 'title', 'image_path'])
            ->filter(fn (GalleryItem $galleryItem): bool => $this->usableGalleryImagePath($galleryItem) !== null)
            ->map(fn (GalleryItem $galleryItem): array => [
                'id' => $galleryItem->id,
                'title' => $galleryItem->title,
                'image_url' => $galleryItem->image_url,
            ])
            ->values();

        return Inertia::render('admin/homepage-media/index', [
            'slots' => $slotPayloads,
            'items' => $items
                ->getCollection()
                ->map(fn (HomepageMedia $media): array => [
                    'id' => $media->id,
                    'title' => $media->title,
                    'position' => $media->position->value,
                    'position_label' => $media->position->label(),
                    'image_url' => $media->image_url,
                    'is_active_hero' => $activeHeroId === $media->id,
                    'is_active_banner' => $activeBannerId === $media->id,
                ])
                ->all(),
            'pagination' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
                'from' => $items->firstItem(),
                'to' => $items->lastItem(),
                'links' => $links
                    ->map(fn (array $link, int $index): array => [
                        'label' => match ($index) {
                            0 => 'Sebelumnya',
                            $lastLinkIndex => 'Berikutnya',
                            default => (string) $link['label'],
                        },
                        'url' => $link['url'],
                        'active' => (bool) $link['active'],
                    ])
                    ->all(),
            ],
            'galleryItems' => $galleryItems->all(),
        ]);
    }

    /**
     * Store a newly created homepage media item from an upload or copied gallery image.
     */
    public function store(
        StoreHomepageMediaRequest $request,
        StoreImage $storeImage,
        CopyImage $copyImage,
        DeleteImage $deleteImage,
    ): RedirectResponse {
        $validated = $request->validated();
        $createdImagePath = null;

        try {
            $media = DB::transaction(function () use ($request, $validated, $storeImage, $copyImage, &$createdImagePath): HomepageMedia {
                $resolvedPath = $this->resolveImagePath($request, $validated, $storeImage, $copyImage);

                if ($resolvedPath === null) {
                    throw ValidationException::withMessages([
                        'image_path' => __('validation.required', ['attribute' => 'foto beranda']),
                    ]);
                }

                $createdImagePath = $resolvedPath;

                return HomepageMedia::query()->create([
                    'title' => $validated['title'],
                    'position' => $validated['position'],
                    'image_path' => $createdImagePath,
                ]);
            });
        } catch (InvalidArgumentException) {
            if ($createdImagePath !== null) {
                $deleteImage->handle($createdImagePath);
            }

            throw ValidationException::withMessages([
                'image_path' => __('validation.image', ['attribute' => 'foto beranda']),
            ]);
        } catch (Throwable $exception) {
            if ($createdImagePath !== null) {
                $deleteImage->handle($createdImagePath);
            }

            throw $exception;
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Foto beranda "%s" berhasil ditambahkan.', $media->title),
        ]);

        return to_route('admin.homepage-media.index');
    }

    /**
     * Update the specified homepage media item, preserving its image unless a replacement is supplied.
     */
    public function update(
        UpdateHomepageMediaRequest $request,
        HomepageMedia $homepageMedia,
        StoreImage $storeImage,
        CopyImage $copyImage,
        DeleteImage $deleteImage,
    ): RedirectResponse {
        $validated = $request->validated();
        $createdImagePath = null;
        $imageCommitted = false;

        try {
            DB::transaction(function () use ($request, $validated, $homepageMedia, $storeImage, $copyImage, &$createdImagePath, &$imageCommitted): void {
                // Registered before any model cleanup callbacks so a committed image is
                // never treated as rollback cleanup when an after-commit callback throws.
                DB::afterCommit(static function () use (&$imageCommitted): void {
                    $imageCommitted = true;
                });

                $attributes = [
                    'title' => $validated['title'],
                    'position' => $validated['position'],
                ];

                $resolvedPath = $this->resolveImagePath($request, $validated, $storeImage, $copyImage);

                if ($resolvedPath !== null) {
                    $createdImagePath = $resolvedPath;
                    $attributes['image_path'] = $resolvedPath;
                }

                $homepageMedia->update($attributes);
            });
        } catch (InvalidArgumentException) {
            if ($createdImagePath !== null && ! $imageCommitted) {
                $deleteImage->handle($createdImagePath);
            }

            throw ValidationException::withMessages([
                'image_path' => __('validation.image', ['attribute' => 'foto beranda']),
            ]);
        } catch (Throwable $exception) {
            if ($createdImagePath !== null && ! $imageCommitted) {
                $deleteImage->handle($createdImagePath);
            }

            throw $exception;
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Foto beranda "%s" berhasil diperbarui.', $homepageMedia->title),
        ]);

        return to_route('admin.homepage-media.index');
    }

    /**
     * Delete the specified homepage media item, letting nullOnDelete clear active slots.
     */
    public function destroy(HomepageMedia $homepageMedia): RedirectResponse
    {
        $mediaTitle = $homepageMedia->title;

        DB::transaction(static function () use ($homepageMedia): void {
            $homepageMedia->delete();
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Foto beranda "%s" berhasil dihapus.', $mediaTitle),
        ]);

        return to_route('admin.homepage-media.index');
    }

    /**
     * Activate the specified homepage media item for either the Hero or Banner slot.
     */
    public function activate(
        ActivateHomepageMediaRequest $request,
        HomepageMedia $homepageMedia,
        ActivateMediaSlot $activateMediaSlot,
    ): RedirectResponse {
        $position = HomepagePosition::from((string) $request->validated('slot'));

        $activateMediaSlot->handle($position, $homepageMedia);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Foto "%s" berhasil dipasang ke %s.', $homepageMedia->title, $position->label()),
        ]);

        return to_route('admin.homepage-media.index');
    }

    /**
     * Build the admin slot preview payload without exposing internal storage paths.
     *
     * @return array{
     *     slot: string,
     *     label: string,
     *     media_id: int|null,
     *     title: string|null,
     *     image_url: string,
     *     is_placeholder: bool,
     *     has_active_media: bool
     * }
     */
    private function formatSlotPayload(
        HomepagePosition $position,
        ?HomepageSlot $slot,
        string $placeholderUrl,
    ): array {
        $media = $slot?->homepageMedia;

        if (! $media instanceof HomepageMedia) {
            return [
                'slot' => $position->value,
                'label' => $position->label(),
                'media_id' => null,
                'title' => null,
                'image_url' => $placeholderUrl,
                'is_placeholder' => true,
                'has_active_media' => false,
            ];
        }

        $imageUrl = $media->image_url;

        return [
            'slot' => $position->value,
            'label' => $position->label(),
            'media_id' => $media->id,
            'title' => $media->title,
            'image_url' => $imageUrl,
            'is_placeholder' => $imageUrl === $placeholderUrl,
            'has_active_media' => true,
        ];
    }

    /**
     * Resolve the submitted image source into an independent homepage media file path.
     *
     * @param  array<string, mixed>  $validated
     */
    private function resolveImagePath(
        Request $request,
        array $validated,
        StoreImage $storeImage,
        CopyImage $copyImage,
    ): ?string {
        $imageFile = $request->file('image_path');

        if ($imageFile instanceof UploadedFile) {
            return $storeImage->handle($imageFile, MediaDirectory::Homepage);
        }

        $galleryItemId = $validated['source_gallery_item_id'] ?? null;

        if ($galleryItemId === null || $galleryItemId === '') {
            return null;
        }

        $galleryItem = GalleryItem::query()->find((int) $galleryItemId);
        $sourcePath = $galleryItem instanceof GalleryItem ? $this->usableGalleryImagePath($galleryItem) : null;

        if ($sourcePath === null) {
            throw ValidationException::withMessages([
                'source_gallery_item_id' => 'Foto galeri yang dipilih tidak tersedia atau berkas gambarnya hilang.',
            ]);
        }

        return $copyImage->handle($sourcePath, MediaDirectory::Homepage, MediaDirectory::Gallery);
    }

    /**
     * Return the gallery image path only when it is a managed gallery file present on disk.
     */
    private function usableGalleryImagePath(GalleryItem $galleryItem): ?string
    {
        $managedPath = MediaDirectory::normalizeManagedPath($galleryItem->image_path);

        if ($managedPath === null
            || ! str_starts_with($managedPath, MediaDirectory::Gallery->directory().'/')
            || ! Storage::disk('public')->exists($managedPath)) {
            return null;
        }

        return $managedPath;
    }
}
