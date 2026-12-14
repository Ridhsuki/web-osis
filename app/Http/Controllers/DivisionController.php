<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\Member;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Inertia\Inertia;
use Inertia\Response;

class DivisionController extends Controller
{
    /**
     * Render the public Divisi page grouped by the approved division order.
     */
    public function __invoke(): Response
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
            ->get(['id', 'name', 'sort_order']);

        return Inertia::render('divisions', [
            'divisions' => $divisions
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
