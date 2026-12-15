<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Media\CopyImage;
use App\Actions\Media\DeleteImage;
use App\Actions\Media\StoreImage;
use App\Enums\MediaDirectory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePillarRequest;
use App\Http\Requests\Admin\UpdatePillarRequest;
use App\Models\Member;
use App\Models\Pillar;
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

class PillarController extends Controller
{
    /**
     * Display the ordered pillar management list with the selectable member photos.
     */
    public function index(): Response
    {
        $pillars = Pillar::query()
            ->select(['id', 'title', 'description', 'avatar_path', 'sort_order'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $memberPhotos = Member::query()
            ->whereNotNull('photo_path')
            ->where('photo_path', '!=', '')
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'photo_path'])
            ->filter(fn (Member $member): bool => $this->usableMemberPhotoPath($member) !== null)
            ->map(fn (Member $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'photo_url' => $member->photo_url,
            ])
            ->values();

        return Inertia::render('admin/pillars/index', [
            'pillars' => $pillars
                ->map(fn (Pillar $pillar): array => [
                    'id' => $pillar->id,
                    'title' => $pillar->title,
                    'description' => $pillar->description,
                    'sort_order' => $pillar->sort_order,
                    'avatar_url' => $pillar->avatar_url,
                ])
                ->all(),
            'memberPhotos' => $memberPhotos->all(),
        ]);
    }

    /**
     * Store a newly created pillar with an optional uploaded or copied icon.
     */
    public function store(
        StorePillarRequest $request,
        StoreImage $storeImage,
        CopyImage $copyImage,
        DeleteImage $deleteImage,
    ): RedirectResponse {
        $validated = $request->validated();
        $createdImagePath = null;

        try {
            $pillar = DB::transaction(function () use ($request, $validated, $storeImage, $copyImage, &$createdImagePath): Pillar {
                $createdImagePath = $this->resolveIconPath($request, $validated, $storeImage, $copyImage);

                return Pillar::query()->create([
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                    'sort_order' => (int) $validated['sort_order'],
                    'avatar_path' => $createdImagePath,
                ]);
            });
        } catch (InvalidArgumentException) {
            if ($createdImagePath !== null) {
                $deleteImage->handle($createdImagePath);
            }

            throw ValidationException::withMessages([
                'avatar_path' => __('validation.image', ['attribute' => 'ikon pilar']),
            ]);
        } catch (Throwable $exception) {
            if ($createdImagePath !== null) {
                $deleteImage->handle($createdImagePath);
            }

            throw $exception;
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Pilar "%s" berhasil ditambahkan.', $pillar->title),
        ]);

        return to_route('admin.pillars.index');
    }

    /**
     * Update the specified pillar, keeping the stored icon unless a replacement is submitted.
     */
    public function update(
        UpdatePillarRequest $request,
        Pillar $pillar,
        StoreImage $storeImage,
        CopyImage $copyImage,
        DeleteImage $deleteImage,
    ): RedirectResponse {
        $validated = $request->validated();
        $createdImagePath = null;
        $imageCommitted = false;

        try {
            DB::transaction(function () use ($request, $validated, $pillar, $storeImage, $copyImage, &$createdImagePath, &$imageCommitted): void {
                // Registered before any model cleanup callbacks so a committed icon is
                // never treated as rollback cleanup when an after-commit callback throws.
                DB::afterCommit(static function () use (&$imageCommitted): void {
                    $imageCommitted = true;
                });

                $attributes = [
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                    'sort_order' => (int) $validated['sort_order'],
                ];

                $iconPath = $this->resolveIconPath($request, $validated, $storeImage, $copyImage);

                if ($iconPath !== null) {
                    $createdImagePath = $iconPath;
                    $attributes['avatar_path'] = $iconPath;
                }

                $pillar->update($attributes);
            });
        } catch (InvalidArgumentException) {
            if ($createdImagePath !== null && ! $imageCommitted) {
                $deleteImage->handle($createdImagePath);
            }

            throw ValidationException::withMessages([
                'avatar_path' => __('validation.image', ['attribute' => 'ikon pilar']),
            ]);
        } catch (Throwable $exception) {
            if ($createdImagePath !== null && ! $imageCommitted) {
                $deleteImage->handle($createdImagePath);
            }

            throw $exception;
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Pilar "%s" berhasil diperbarui.', $pillar->title),
        ]);

        return to_route('admin.pillars.index');
    }

    /**
     * Delete the specified pillar and clean up its own managed icon after commit.
     */
    public function destroy(Pillar $pillar): RedirectResponse
    {
        $pillarTitle = $pillar->title;

        DB::transaction(static function () use ($pillar): void {
            $pillar->delete();
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Pilar "%s" berhasil dihapus.', $pillarTitle),
        ]);

        return to_route('admin.pillars.index');
    }

    /**
     * Resolve the submitted icon source into a newly owned pillar file path.
     *
     * Uploads are stored through the shared media service, and member photos are
     * always copied so the pillar never shares a file with the member.
     *
     * @param  array<string, mixed>  $validated
     */
    private function resolveIconPath(
        Request $request,
        array $validated,
        StoreImage $storeImage,
        CopyImage $copyImage,
    ): ?string {
        $iconFile = $request->file('avatar_path');

        if ($iconFile instanceof UploadedFile) {
            return $storeImage->handle($iconFile, MediaDirectory::Pillars);
        }

        $memberId = $validated['source_member_id'] ?? null;

        if ($memberId === null || $memberId === '') {
            return null;
        }

        $member = Member::query()->find((int) $memberId);
        $sourcePath = $member instanceof Member ? $this->usableMemberPhotoPath($member) : null;

        if ($sourcePath === null) {
            throw ValidationException::withMessages([
                'source_member_id' => 'Anggota yang dipilih belum memiliki foto yang dapat digunakan.',
            ]);
        }

        return $copyImage->handle($sourcePath, MediaDirectory::Pillars, MediaDirectory::Members);
    }

    /**
     * Get the member photo path only when it is a managed member file that exists on disk.
     */
    private function usableMemberPhotoPath(Member $member): ?string
    {
        $managedPath = MediaDirectory::normalizeManagedPath($member->photo_path);

        if ($managedPath === null
            || ! str_starts_with($managedPath, MediaDirectory::Members->directory().'/')
            || ! Storage::disk('public')->exists($managedPath)) {
            return null;
        }

        return $managedPath;
    }
}
