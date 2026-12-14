<?php

namespace App\Http\Controllers;

use App\Enums\Gender;
use App\Models\Division;
use App\Models\Member;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    private const int PER_PAGE = 12;

    private const int SEARCH_MAX_LENGTH = 100;

    private const string LIKE_ESCAPE_CHARACTER = '!';

    /**
     * Render the public Anggota directory with server-side filters and search.
     */
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $divisions = Division::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name']);

        $divisionId = $this->normalizedDivisionId(
            $request->query('division_id'),
            $divisions,
        );
        $gender = $this->normalizedGender($request->query('gender'));
        $search = $this->normalizedSearch($request->query('q'));

        $filters = [
            'division_id' => $divisionId,
            'gender' => $gender?->value,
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
                $gender !== null,
                fn (Builder $query): Builder => $query->where('members.gender', $gender->value),
            )
            ->when(
                $search !== null,
                function (Builder $query) use ($search): void {
                    $this->applySearch($query, $search);
                },
            )
            ->orderBy('members.id')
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

            return redirect()->route('members.index', $query);
        }

        $links = $members->linkCollection()->values();
        $lastLinkIndex = $links->count() - 1;

        return Inertia::render('members', [
            'members' => $members
                ->getCollection()
                ->map(fn (Member $member): array => [
                    'id' => $member->id,
                    'division_id' => $member->division_id,
                    'name' => $member->name,
                    'gender' => $member->gender->value,
                    'gender_label' => $member->gender->label(),
                    'photo_url' => $member->photo_url,
                    'vision_mission' => $member->vision_mission,
                    'division_name' => $member->division->name,
                    'registered_at_label' => $this->registeredAtLabel($member),
                ])
                ->all(),
            'divisions' => $divisions
                ->map(fn (Division $division): array => [
                    'id' => $division->id,
                    'name' => $division->name,
                ])
                ->all(),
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
     * Normalize an incoming division filter against the existing divisions.
     *
     * @param  Collection<int, Division>  $divisions
     */
    private function normalizedDivisionId(mixed $value, Collection $divisions): ?int
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $candidate = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]],
        );

        if ($candidate === false) {
            return null;
        }

        return $divisions->contains('id', $candidate) ? $candidate : null;
    }

    /**
     * Normalize an incoming gender filter, ignoring unsupported values.
     */
    private function normalizedGender(mixed $value): ?Gender
    {
        return is_string($value) ? Gender::tryFrom($value) : null;
    }

    /**
     * Normalize an incoming search term, trimming and capping its length.
     */
    private function normalizedSearch(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return null;
        }

        return mb_substr($trimmed, 0, self::SEARCH_MAX_LENGTH);
    }

    /**
     * Apply the grouped name and vision/mission search conditions.
     *
     * @param  Builder<Member>  $query
     */
    private function applySearch(Builder $query, string $search): void
    {
        $term = '%'.$this->escapeLike(mb_strtolower($search, 'UTF-8')).'%';
        $escape = self::LIKE_ESCAPE_CHARACTER;

        $query->where(function (Builder $query) use ($term, $escape): void {
            $query->whereRaw("LOWER(members.name) LIKE ? ESCAPE '{$escape}'", [$term])
                ->orWhereRaw("LOWER(members.vision_mission) LIKE ? ESCAPE '{$escape}'", [$term]);
        });
    }

    /**
     * Escape user wildcards so LIKE treats them as literal characters.
     */
    private function escapeLike(string $value): string
    {
        return str_replace(
            [self::LIKE_ESCAPE_CHARACTER, '%', '_'],
            [
                self::LIKE_ESCAPE_CHARACTER.self::LIKE_ESCAPE_CHARACTER,
                self::LIKE_ESCAPE_CHARACTER.'%',
                self::LIKE_ESCAPE_CHARACTER.'_',
            ],
            $value,
        );
    }

    /**
     * Format the member registration date in Indonesian.
     */
    private function registeredAtLabel(Member $member): ?string
    {
        if (! $member->created_at) {
            return null;
        }

        $registeredAt = CarbonImmutable::parse($member->created_at);
        $registeredAt->locale('id');

        return $registeredAt->translatedFormat('j F Y');
    }
}
