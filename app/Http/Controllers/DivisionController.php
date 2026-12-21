<?php

namespace App\Http\Controllers;

use App\Actions\Seo\BuildSeoMetadata;
use App\Models\Division;
use App\Models\Member;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class DivisionController extends Controller
{
    /**
     * Number of ordered division sections rendered per public page.
     */
    public const int PER_PAGE = 6;

    public function __construct(private readonly BuildSeoMetadata $buildSeoMetadata) {}

    /**
     * Render the public Divisi page grouped by the approved division order.
     */
    public function __invoke(): Response|RedirectResponse
    {
        $divisions = Division::query()
            ->with(['members' => function (HasMany $query): void {
                $query
                    ->select([
                        'id',
                        'division_id',
                        'name',
                        'gender',
                        'photo_path',
                        'vision_mission',
                        'created_at',
                    ])
                    ->orderBy('id');
            }])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(self::PER_PAGE, ['id', 'name', 'sort_order']);

        if ($divisions->currentPage() > $divisions->lastPage()) {
            return redirect()->route(
                'divisions.index',
                $divisions->lastPage() > 1 ? ['page' => $divisions->lastPage()] : [],
            );
        }

        $links = $divisions->linkCollection()->values();
        $lastLinkIndex = $links->count() - 1;

        return Inertia::render('divisions', [
            'seo' => $this->buildSeoMetadata->forDivisions($divisions->currentPage(), $divisions->lastPage()),
            'divisions' => $divisions
                ->getCollection()
                ->map(fn (Division $division): array => [
                    'id' => $division->id,
                    'name' => $division->name,
                    'sort_order' => $division->sort_order,
                    'members' => $division->members
                        ->map(fn (Member $member): array => [
                            'id' => $member->id,
                            'division_id' => $member->division_id,
                            'name' => $member->name,
                            'gender' => $member->gender->value,
                            'gender_label' => $member->gender->label(),
                            'photo_url' => $member->photo_url,
                            'vision_mission' => $member->vision_mission,
                            'division_name' => $division->name,
                            'registered_at_label' => $this->registeredAtLabel($member),
                        ])
                        ->all(),
                ])
                ->all(),
            'pagination' => [
                'current_page' => $divisions->currentPage(),
                'last_page' => $divisions->lastPage(),
                'per_page' => $divisions->perPage(),
                'total' => $divisions->total(),
                'from' => $divisions->firstItem(),
                'to' => $divisions->lastItem(),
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
