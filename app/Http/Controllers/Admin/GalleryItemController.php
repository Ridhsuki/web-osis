<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Media\DeleteImage;
use App\Actions\Media\StoreImage;
use App\Enums\MediaDirectory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreGalleryItemRequest;
use App\Http\Requests\Admin\UpdateGalleryItemRequest;
use App\Models\GalleryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Throwable;

class GalleryItemController extends Controller
{
    private const int PER_PAGE = 12;

    /**
     * Display the paginated authenticated gallery management grid.
     */
    public function index(): Response|RedirectResponse
    {
        $items = GalleryItem::query()
            ->select(['id', 'title', 'description', 'image_path', 'created_at'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        if ($items->currentPage() > $items->lastPage()) {
            return to_route(
                'admin.gallery.index',
                $items->lastPage() > 1 ? ['page' => $items->lastPage()] : [],
            );
        }

        $links = $items->linkCollection()->values();
        $lastLinkIndex = $links->count() - 1;

        return Inertia::render('admin/gallery/index', [
            'items' => $items
                ->getCollection()
                ->map(fn (GalleryItem $item): array => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'description' => $item->description,
                    'image_url' => $item->image_url,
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
        ]);
    }

    /**
     * Store a newly created gallery item with its required managed image.
     */
    public function store(StoreGalleryItemRequest $request, StoreImage $storeImage, DeleteImage $deleteImage): RedirectResponse
    {
        $validated = $request->validated();
        $uploadedImagePath = null;
        $imageFile = $request->file('image_path');

        if (! $imageFile instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'image_path' => __('validation.required', ['attribute' => 'foto galeri']),
            ]);
        }

        try {
            $item = DB::transaction(function () use ($validated, $imageFile, $storeImage, &$uploadedImagePath): GalleryItem {
                $uploadedImagePath = $storeImage->handle($imageFile, MediaDirectory::Gallery);

                return GalleryItem::query()->create([
                    'title' => $validated['title'],
                    'image_path' => $uploadedImagePath,
                    'description' => $validated['description'],
                ]);
            });
        } catch (InvalidArgumentException $exception) {
            if ($uploadedImagePath !== null) {
                $deleteImage->handle($uploadedImagePath);
            }

            throw ValidationException::withMessages([
                'image_path' => __('validation.image', ['attribute' => 'foto galeri']),
            ]);
        } catch (Throwable $exception) {
            if ($uploadedImagePath !== null) {
                $deleteImage->handle($uploadedImagePath);
            }

            throw $exception;
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Foto galeri "%s" berhasil ditambahkan.', $item->title),
        ]);

        return to_route('admin.gallery.index');
    }

    /**
     * Update the specified gallery item, keeping the stored image unless a replacement is uploaded.
     */
    public function update(
        UpdateGalleryItemRequest $request,
        GalleryItem $galleryItem,
        StoreImage $storeImage,
        DeleteImage $deleteImage,
    ): RedirectResponse {
        $validated = $request->validated();
        $uploadedImagePath = null;
        $imageCommitted = false;

        try {
            DB::transaction(function () use ($request, $validated, $galleryItem, $storeImage, &$uploadedImagePath, &$imageCommitted): void {
                // Registered before any model cleanup callbacks so a committed upload is
                // never treated as rollback cleanup when an after-commit callback throws.
                DB::afterCommit(static function () use (&$imageCommitted): void {
                    $imageCommitted = true;
                });

                $attributes = [
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                ];

                $imageFile = $request->file('image_path');

                if ($imageFile instanceof UploadedFile) {
                    $uploadedImagePath = $storeImage->handle($imageFile, MediaDirectory::Gallery);
                    $attributes['image_path'] = $uploadedImagePath;
                }

                $galleryItem->update($attributes);
            });
        } catch (InvalidArgumentException $exception) {
            if ($uploadedImagePath !== null && ! $imageCommitted) {
                $deleteImage->handle($uploadedImagePath);
            }

            throw ValidationException::withMessages([
                'image_path' => __('validation.image', ['attribute' => 'foto galeri']),
            ]);
        } catch (Throwable $exception) {
            if ($uploadedImagePath !== null && ! $imageCommitted) {
                $deleteImage->handle($uploadedImagePath);
            }

            throw $exception;
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Foto galeri "%s" berhasil diperbarui.', $galleryItem->title),
        ]);

        return to_route('admin.gallery.index');
    }

    /**
     * Delete the specified gallery item and clean up its managed image after commit.
     */
    public function destroy(GalleryItem $galleryItem): RedirectResponse
    {
        $itemTitle = $galleryItem->title;

        DB::transaction(static function () use ($galleryItem): void {
            $galleryItem->delete();
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Foto galeri "%s" berhasil dihapus.', $itemTitle),
        ]);

        return to_route('admin.gallery.index');
    }
}
