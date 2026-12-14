<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Media\DeleteImage;
use App\Actions\Media\StoreImage;
use App\Concerns\FiltersMembers;
use App\Enums\Gender;
use App\Enums\MediaDirectory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMemberRequest;
use App\Http\Requests\Admin\UpdateMemberRequest;
use App\Models\Division;
use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Throwable;

class MemberController extends Controller
{
    use FiltersMembers;

    private const int PER_PAGE = 15;

    /**
     * Display the authenticated member management directory with search and division filtering.
     */
    public function index(Request $request): Response|RedirectResponse
    {
        $divisions = Division::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name']);

        $divisionId = $this->normalizedDivisionId(
            $request->query('division_id'),
            $divisions,
        );
        $search = $this->normalizedSearch($request->query('q'));

        $filters = [
            'division_id' => $divisionId,
            'q' => $search,
        ];

        $members = Member::query()
            ->with('division:id,name')
            ->select([
                'id',
                'division_id',
                'name',
                'gender',
                'photo_path',
                'vision_mission',
                'created_at',
            ])
            ->when(
                $divisionId !== null,
                fn (Builder $query): Builder => $query->where('members.division_id', $divisionId),
            )
            ->when(
                $search !== null,
                function (Builder $query) use ($search): void {
                    $this->applyMemberSearch($query, $search);
                },
            )
            ->orderByDesc('members.id')
            ->paginate(self::PER_PAGE)
            ->appends(array_filter($filters, fn (mixed $value): bool => $value !== null));

        if ($members->currentPage() > $members->lastPage()) {
            $query = array_filter(
                $filters,
                fn (mixed $value): bool => $value !== null,
            );

            if ($members->lastPage() > 1) {
                $query['page'] = $members->lastPage();
            }

            return to_route('admin.members.index', $query);
        }

        $links = $members->linkCollection()->values();
        $lastLinkIndex = $links->count() - 1;

        return Inertia::render('admin/members/index', [
            'members' => $members
                ->getCollection()
                ->map(fn (Member $member): array => [
                    'id' => $member->id,
                    'division_id' => $member->division_id,
                    'division_name' => $member->division->name,
                    'name' => $member->name,
                    'gender' => $member->gender->value,
                    'gender_label' => $member->gender->label(),
                    'photo_url' => $member->photo_url,
                    'has_photo' => is_string($member->photo_path) && $member->photo_path !== '',
                    'vision_mission' => $member->vision_mission,
                ])
                ->all(),
            'divisions' => $divisions
                ->map(fn (Division $division): array => [
                    'id' => $division->id,
                    'name' => $division->name,
                ])
                ->all(),
            'genders' => array_map(
                fn (Gender $gender): array => [
                    'value' => $gender->value,
                    'label' => $gender->label(),
                ],
                Gender::cases(),
            ),
            'filters' => $filters,
            'pagination' => [
                'current_page' => $members->currentPage(),
                'last_page' => $members->lastPage(),
                'per_page' => $members->perPage(),
                'total' => $members->total(),
                'from' => $members->firstItem(),
                'to' => $members->lastItem(),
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
            'total_members' => Member::query()->count(),
        ]);
    }

    /**
     * Store a newly created member with optional photo upload.
     */
    public function store(StoreMemberRequest $request, StoreImage $storeImage, DeleteImage $deleteImage): RedirectResponse
    {
        $validated = $request->validated();
        $uploadedPhotoPath = null;

        try {
            $member = DB::transaction(function () use ($request, $validated, $storeImage, &$uploadedPhotoPath): Member {
                $photoFile = $request->file('photo_path');

                if ($photoFile instanceof UploadedFile) {
                    $uploadedPhotoPath = $storeImage->handle($photoFile, MediaDirectory::Members);
                }

                return Member::query()->create([
                    'division_id' => (int) $validated['division_id'],
                    'name' => $validated['name'],
                    'gender' => $validated['gender'],
                    'photo_path' => $uploadedPhotoPath,
                    'vision_mission' => $validated['vision_mission'],
                ]);
            });
        } catch (InvalidArgumentException $exception) {
            if ($uploadedPhotoPath !== null) {
                $deleteImage->handle($uploadedPhotoPath);
            }

            throw ValidationException::withMessages([
                'photo_path' => __('validation.image', ['attribute' => 'foto anggota']),
            ]);
        } catch (Throwable $exception) {
            if ($uploadedPhotoPath !== null) {
                $deleteImage->handle($uploadedPhotoPath);
            }

            throw $exception;
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Anggota "%s" berhasil ditambahkan.', $member->name),
        ]);

        return to_route('admin.members.index');
    }

    /**
     * Update the specified member, handling optional photo replacement or removal.
     */
    public function update(UpdateMemberRequest $request, Member $member, StoreImage $storeImage, DeleteImage $deleteImage): RedirectResponse
    {
        $validated = $request->validated();
        $uploadedPhotoPath = null;

        try {
            DB::transaction(function () use ($request, $validated, $member, $storeImage, &$uploadedPhotoPath): void {
                $attributes = [
                    'division_id' => (int) $validated['division_id'],
                    'name' => $validated['name'],
                    'gender' => $validated['gender'],
                    'vision_mission' => $validated['vision_mission'],
                ];

                $photoFile = $request->file('photo_path');

                if ($photoFile instanceof UploadedFile) {
                    $uploadedPhotoPath = $storeImage->handle($photoFile, MediaDirectory::Members);
                    $attributes['photo_path'] = $uploadedPhotoPath;
                } elseif ($request->boolean('remove_photo')) {
                    $attributes['photo_path'] = null;
                }

                $member->update($attributes);
            });
        } catch (InvalidArgumentException $exception) {
            if ($uploadedPhotoPath !== null) {
                $deleteImage->handle($uploadedPhotoPath);
            }

            throw ValidationException::withMessages([
                'photo_path' => __('validation.image', ['attribute' => 'foto anggota']),
            ]);
        } catch (Throwable $exception) {
            if ($uploadedPhotoPath !== null) {
                $deleteImage->handle($uploadedPhotoPath);
            }

            throw $exception;
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Profil anggota "%s" berhasil diperbarui.', $member->name),
        ]);

        return to_route('admin.members.index');
    }

    /**
     * Delete the specified member and clean up its managed photo file after commit.
     */
    public function destroy(Member $member): RedirectResponse
    {
        $memberName = $member->name;

        DB::transaction(static function () use ($member): void {
            $member->delete();
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Anggota "%s" berhasil dihapus.', $memberName),
        ]);

        return to_route('admin.members.index');
    }
}
