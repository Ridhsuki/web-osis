<?php

use App\Actions\Media\ResolveImageUrl;
use App\Enums\Gender;
use App\Models\Division;
use App\Models\FinanceTransaction;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('divisi route renders the divisions inertia page with the documented props', function () {
    $division = Division::factory()->create([
        'name' => 'Divisi Keagamaan',
        'sort_order' => 1,
    ]);

    $member = Member::factory()->male()->create([
        'division_id' => $division->id,
        'name' => 'Zaidan Hakim Pratama',
        'vision_mission' => "Visi: Budaya Qur'ani.\nMisi: Tasmi' pekanan.",
    ]);

    expect(route('divisions.index'))->toBe(url('/divisi'));

    $this->get('/divisi')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('divisions')
            ->has('divisions', 1)
            ->has('divisions.0', fn (Assert $division) => $division
                ->hasAll(['id', 'name', 'sort_order', 'members'])
                ->missing('name_key')
                ->missing('created_at')
                ->missing('updated_at'),
            )
            ->where('divisions.0.id', $division->id)
            ->where('divisions.0.name', 'Divisi Keagamaan')
            ->where('divisions.0.sort_order', 1)
            ->has('divisions.0.members', 1)
            ->where('divisions.0.members.0.id', $member->id)
            ->has('divisions.0.members.0', fn (Assert $member) => $member
                ->hasAll([
                    'id',
                    'division_id',
                    'name',
                    'gender',
                    'gender_label',
                    'photo_url',
                    'vision_mission',
                    'division_name',
                    'registered_at_label',
                ])
                ->missing('photo_path')
                ->missing('created_at')
                ->missing('updated_at'),
            ),
        );
});

test('divisi page uses the public layout for a non-admin inertia component', function () {
    $app = file_get_contents(resource_path('js/app.tsx'));

    expect($app)
        ->toContain("import PublicLayout from '@/layouts/public-layout';")
        ->toContain("default:\n                return PublicLayout;");

    $this->get('/divisi')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('divisions'));
});

test('divisions are ordered by sort order with an id tie-breaker', function () {
    $secondDivision = Division::factory()->create([
        'name' => 'Divisi Kedua',
        'sort_order' => 2,
    ]);
    $firstDivision = Division::factory()->create([
        'name' => 'Divisi Pertama',
        'sort_order' => 1,
    ]);
    $firstTieBreaker = Division::factory()->create([
        'name' => 'Divisi Pertama B',
        'sort_order' => 1,
    ]);

    $this->get('/divisi')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('divisions', 3)
            ->where('divisions.0.id', $firstDivision->id)
            ->where('divisions.1.id', $firstTieBreaker->id)
            ->where('divisions.2.id', $secondDivision->id),
        );
});

test('divisi page paginates ordered divisions without loading the whole list', function () {
    $divisions = collect(range(1, 8))->map(
        fn (int $sortOrder): Division => Division::factory()->create([
            'name' => sprintf('Divisi Urutan %d', $sortOrder),
            'sort_order' => $sortOrder,
        ]),
    );

    $this->get('/divisi')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('divisions')
            ->has('divisions', 6)
            ->where('divisions.0.id', $divisions[0]->id)
            ->where('divisions.5.id', $divisions[5]->id)
            ->where('pagination.current_page', 1)
            ->where('pagination.last_page', 2)
            ->where('pagination.per_page', 6)
            ->where('pagination.total', 8)
            ->where('pagination.from', 1)
            ->where('pagination.to', 6)
            ->has('pagination.links', 4),
        );

    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->get('/divisi?page=2')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('divisions')
            ->has('divisions', 2)
            ->where('divisions.0.id', $divisions[6]->id)
            ->where('divisions.1.id', $divisions[7]->id)
            ->where('pagination.current_page', 2)
            ->where('pagination.last_page', 2)
            ->where('pagination.from', 7)
            ->where('pagination.to', 8),
        );

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $divisionSelect = collect($queries)
        ->pluck('query')
        ->first(fn (string $sql): bool => ! str_contains(strtolower($sql), 'count(*)')
            && (str_contains(strtolower($sql), 'from "divisions"') || str_contains(strtolower($sql), 'from `divisions`')));

    expect($divisionSelect)->not->toBeNull()
        ->and(strtolower((string) $divisionSelect))->toContain('limit 6');
});

test('divisi page redirects an out-of-range page to the last valid page', function () {
    Division::factory()->count(8)->create();

    $this->get('/divisi?page=99')
        ->assertRedirect(route('divisions.index', ['page' => 2]));

    $this->get(route('divisions.index', ['page' => 99]))
        ->assertRedirect('/divisi?page=2');
});

test('members are grouped under the correct division and ordered by id', function () {
    $firstDivision = Division::factory()->create([
        'name' => 'Divisi Pertama',
        'sort_order' => 1,
    ]);
    $secondDivision = Division::factory()->create([
        'name' => 'Divisi Kedua',
        'sort_order' => 2,
    ]);

    $firstMember = Member::factory()->male()->create([
        'division_id' => $firstDivision->id,
        'name' => 'Anggota Pertama B',
    ]);
    $secondDivisionMember = Member::factory()->female()->create([
        'division_id' => $secondDivision->id,
        'name' => 'Anggota Divisi Kedua',
    ]);
    $lastMember = Member::factory()->male()->create([
        'division_id' => $firstDivision->id,
        'name' => 'Anggota Pertama A',
    ]);

    $this->get('/divisi')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('divisions.0.members', 2)
            ->where('divisions.0.members.0.id', $firstMember->id)
            ->where('divisions.0.members.0.name', 'Anggota Pertama B')
            ->where('divisions.0.members.1.id', $lastMember->id)
            ->where('divisions.0.members.1.name', 'Anggota Pertama A')
            ->has('divisions.1.members', 1)
            ->where('divisions.1.members.0.id', $secondDivisionMember->id)
            ->where('divisions.1.members.0.division_id', $secondDivision->id),
        );
});

test('division without members exposes an empty collection alongside populated divisions and an Indonesian empty state', function () {
    $populatedBefore = Division::factory()->create([
        'name' => 'Divisi Sebelumnya',
        'sort_order' => 1,
    ]);
    $emptyDivision = Division::factory()->create([
        'name' => 'Divisi Tanpa Anggota',
        'sort_order' => 2,
    ]);
    $populatedAfter = Division::factory()->create([
        'name' => 'Divisi Berikutnya',
        'sort_order' => 3,
    ]);

    $firstMember = Member::factory()->create(['division_id' => $populatedBefore->id]);
    $lastMember = Member::factory()->create(['division_id' => $populatedAfter->id]);

    $this->get('/divisi')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('divisions', 3)
            ->where('divisions.0.id', $populatedBefore->id)
            ->has('divisions.0.members', 1)
            ->where('divisions.0.members.0.id', $firstMember->id)
            ->where('divisions.1.id', $emptyDivision->id)
            ->has('divisions.1.members', 0)
            ->where('divisions.2.id', $populatedAfter->id)
            ->has('divisions.2.members', 1)
            ->where('divisions.2.members.0.id', $lastMember->id),
        );

    expect(file_get_contents(resource_path('js/pages/divisions.tsx')))
        ->toContain('Belum ada anggota terdaftar pada divisi ini.');
});

test('divisi page renders a page-level empty state without any divisions', function () {
    $this->get('/divisi')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('divisions')
            ->has('divisions', 0),
        );

    expect(file_get_contents(resource_path('js/pages/divisions.tsx')))
        ->toContain('Belum ada data divisi yang ditambahkan.');
});

test('member payload carries full card and modal data with Indonesian gender labels', function () {
    $division = Division::factory()->create([
        'name' => 'Divisi Pendidikan',
        'sort_order' => 1,
    ]);

    $male = Member::factory()->male()->create([
        'division_id' => $division->id,
        'name' => 'Rafa Aditya Nugraha',
        'vision_mission' => "Visi: Prestasi akademik.\nMisi: Bimbingan lomba.",
    ]);
    $female = Member::factory()->female()->create([
        'division_id' => $division->id,
        'name' => 'Nayla Salsabila Putri',
        'vision_mission' => "Visi: Budaya literasi.\nMisi: Pojok baca kelas.",
    ]);

    $maleRegisteredLabel = $male->created_at
        ->locale('id')
        ->translatedFormat('j F Y');

    $this->get('/divisi')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('divisions.0.members.0.gender', Gender::Male->value)
            ->where('divisions.0.members.0.gender_label', 'Ikhwan')
            ->where('divisions.0.members.0.name', 'Rafa Aditya Nugraha')
            ->where('divisions.0.members.0.vision_mission', "Visi: Prestasi akademik.\nMisi: Bimbingan lomba.")
            ->where('divisions.0.members.0.division_name', 'Divisi Pendidikan')
            ->where('divisions.0.members.0.registered_at_label', $maleRegisteredLabel)
            ->where('divisions.0.members.1.gender', Gender::Female->value)
            ->where('divisions.0.members.1.gender_label', 'Akhwat')
            ->where('divisions.0.members.1.name', 'Nayla Salsabila Putri')
            ->where('divisions.0.members.1.vision_mission', "Visi: Budaya literasi.\nMisi: Pojok baca kelas.")
            ->where('divisions.0.members.1.division_name', 'Divisi Pendidikan'),
        );
});

test('member photos use public URLs and the local placeholder fallback', function () {
    Storage::fake('public');
    Storage::disk('public')->put('osis/members/stored.jpg', 'member-photo-bytes');

    $division = Division::factory()->create(['sort_order' => 1]);

    $storedPhoto = Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Anggota Dengan Foto',
        'photo_path' => 'osis/members/stored.jpg',
    ]);
    $withoutPhoto = Member::factory()->withoutPhoto()->create([
        'division_id' => $division->id,
        'name' => 'Anggota Tanpa Foto',
    ]);
    $missingPhoto = Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Anggota Foto Hilang',
        'photo_path' => 'osis/members/missing.jpg',
    ]);

    $placeholder = app(ResolveImageUrl::class)->placeholderUrl();
    $response = $this->get('/divisi')->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->where('divisions.0.members.0.id', $storedPhoto->id)
        ->where('divisions.0.members.0.photo_url', Storage::disk('public')->url('osis/members/stored.jpg'))
        ->where('divisions.0.members.1.id', $withoutPhoto->id)
        ->where('divisions.0.members.1.photo_url', $placeholder)
        ->where('divisions.0.members.2.id', $missingPhoto->id)
        ->where('divisions.0.members.2.photo_url', $placeholder)
        ->missing('divisions.0.members.0.photo_path'),
    );

    expect($response->getContent())->not->toContain('photo_path');
});

test('divisi page does not expose finance transactions or administrator information', function () {
    FinanceTransaction::factory()->create([
        'description' => 'Rahasia transaksi kas OSIS',
        'amount' => 987654321,
    ]);

    $administrator = User::factory()->create([
        'name' => 'Administrator Rahasia',
        'username' => 'admin.rahasia',
        'email' => 'admin.rahasia@example.test',
    ]);

    $response = $this->get('/divisi')->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->missing('finance')
        ->missing('financeTransactions')
        ->where('auth.user', null)
        ->etc(),
    );

    expect($response->getContent())
        ->not->toContain('Rahasia transaksi kas OSIS')
        ->not->toContain('987654321')
        ->not->toContain('admin.rahasia')
        ->not->toContain($administrator->email);
});

test('divisi page query count stays bounded as divisions and members grow', function () {
    $seedData = function (int $divisions, int $membersPerDivision): void {
        Division::factory()->count($divisions)->create()->each(
            function (Division $division) use ($membersPerDivision): void {
                Member::factory()->count($membersPerDivision)->create([
                    'division_id' => $division->id,
                ]);
            },
        );
    };

    $measure = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get('/divisi')->assertOk();

        $count = DB::getQueryLog();
        DB::disableQueryLog();

        return count($count);
    };

    $seedData(2, 2);
    $smallDatasetQueries = $measure();

    $seedData(8, 6);
    $largeDatasetQueries = $measure();

    expect($largeDatasetQueries)->toBe($smallDatasetQueries)
        ->and($largeDatasetQueries)->toBeLessThanOrEqual(4);
});

test('member card and detail modal keep the reusable accessible contracts', function () {
    $page = file_get_contents(resource_path('js/pages/divisions.tsx'));
    $card = file_get_contents(resource_path('js/components/member-card.tsx'));
    $modal = file_get_contents(resource_path('js/components/member-detail-modal.tsx'));
    $dialog = file_get_contents(resource_path('js/components/ui/dialog.tsx'));

    expect($page)
        ->toContain("import MemberCard from '@/components/member-card';")
        ->toContain("import MemberDetailModal from '@/components/member-detail-modal';")
        ->toContain('variant="compact"')
        ->toContain('MemberDetailModal')
        ->toContain('setSelectedMember')
        ->toContain('aria-label="Navigasi halaman divisi"')
        ->toContain('pagination={pagination}');

    expect($card)
        ->toContain("type MemberCardVariant = 'compact' | 'grid'")
        ->toContain('variant?: MemberCardVariant')
        ->toContain('aria-haspopup="dialog"')
        ->toContain('aria-label={`Lihat detail profil ${member.name}`}')
        ->toContain('type="button"')
        ->toContain('absolute inset-0 z-10')
        ->toContain('<article')
        ->toContain('<h3')
        ->toContain('<p')
        ->toContain('SmartImage')
        ->toContain(
            'onSelect: (member: PublicMember, trigger: HTMLButtonElement) => void',
        );

    expect(substr_count($card, '<button'))->toBe(2)
        ->and(substr_count($card, '</button>'))->toBe(0);

    expect($modal)
        ->toContain('member: PublicMember | null')
        ->toContain('onClose: () => void')
        ->toContain('returnFocusTo')
        ->toContain('onCloseAutoFocus')
        ->toContain('<Dialog')
        ->toContain('DialogContent')
        ->toContain('DialogTitle')
        ->toContain('DialogDescription')
        ->toContain('Tutup Profil')
        ->toContain('whitespace-pre-line');

    expect($dialog)->toContain('<span className="sr-only">Tutup</span>');
});
