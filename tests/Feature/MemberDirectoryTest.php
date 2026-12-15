<?php

use App\Actions\Media\ResolveImageUrl;
use App\Enums\Gender;
use App\Models\Division;
use App\Models\FinanceTransaction;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array<string, mixed>
 */
function memberDirectoryProps(TestResponse $response): array
{
    $page = $response->viewData('page');

    return is_array($page) ? $page['props'] : [];
}

function createMemberInDivision(Division $division, string $name, Gender $gender = Gender::Male, string $visionMission = 'Visi: Pelayanan siswa.'): Member
{
    return Member::factory()->create([
        'division_id' => $division->id,
        'name' => $name,
        'gender' => $gender,
        'vision_mission' => $visionMission,
    ]);
}

test('anggota route renders the members inertia page with the documented props', function () {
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

    $male = createMemberInDivision(
        $firstDivision,
        'Rafa Aditya Nugraha',
        Gender::Male,
        "Visi: Prestasi akademik.\nMisi: Bimbingan lomba.",
    );
    $female = createMemberInDivision(
        $secondDivision,
        'Nayla Salsabila Putri',
        Gender::Female,
        "Visi: Budaya literasi.\nMisi: Pojok baca kelas.",
    );

    expect(route('members.index'))->toBe(url('/anggota'));

    $this->get('/anggota')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('members')
            ->has('divisions', 3)
            ->where('divisions.0.id', $firstDivision->id)
            ->where('divisions.1.id', $firstTieBreaker->id)
            ->where('divisions.2.id', $secondDivision->id)
            ->has('divisions.0', fn (Assert $division) => $division
                ->hasAll(['id', 'name'])
                ->missing('name_key')
                ->missing('sort_order')
                ->missing('created_at')
                ->missing('updated_at'),
            )
            ->has('members', 2)
            ->where('members.0.id', $male->id)
            ->has('members.0', fn (Assert $member) => $member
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
            )
            ->where('members.0.gender', Gender::Male->value)
            ->where('members.0.gender_label', 'Ikhwan')
            ->where('members.0.name', 'Rafa Aditya Nugraha')
            ->where('members.0.division_name', 'Divisi Pertama')
            ->where('members.1.gender', Gender::Female->value)
            ->where('members.1.gender_label', 'Akhwat')
            ->where('members.1.division_name', 'Divisi Kedua')
            ->where('filters.division_id', null)
            ->where('filters.gender', null)
            ->where('filters.q', null)
            ->where('pagination.current_page', 1)
            ->where('pagination.last_page', 1)
            ->where('pagination.total', 2)
            ->where('pagination.from', 1)
            ->where('pagination.to', 2)
            ->where('total_members', 2),
        );
});

test('anggota page uses the public layout for a non-admin inertia component', function () {
    $app = file_get_contents(resource_path('js/app.tsx'));

    expect($app)
        ->toContain("import PublicLayout from '@/layouts/public-layout';")
        ->toContain("default:\n                return PublicLayout;");

    $this->get('/anggota')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('members'));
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
    $response = $this->get('/anggota')->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->where('members.0.id', $storedPhoto->id)
        ->where('members.0.photo_url', Storage::disk('public')->url('osis/members/stored.jpg'))
        ->where('members.1.id', $withoutPhoto->id)
        ->where('members.1.photo_url', $placeholder)
        ->where('members.2.id', $missingPhoto->id)
        ->where('members.2.photo_url', $placeholder)
        ->missing('members.0.photo_path'),
    );

    expect($response->getContent())
        ->not->toContain('photo_path')
        ->not->toContain('osis/members/missing.jpg');
});

test('division filter only returns members from an existing division', function () {
    $firstDivision = Division::factory()->create([
        'name' => 'Divisi Pertama',
        'sort_order' => 1,
    ]);
    $secondDivision = Division::factory()->create([
        'name' => 'Divisi Kedua',
        'sort_order' => 2,
    ]);

    $firstMember = createMemberInDivision($firstDivision, 'Anggota Pertama');
    createMemberInDivision($secondDivision, 'Anggota Kedua');

    $this->get('/anggota?division_id='.$firstDivision->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 1)
            ->where('members.0.id', $firstMember->id)
            ->where('filters.division_id', $firstDivision->id)
            ->where('pagination.total', 1),
        );
});

test('invalid and nonexistent division filters are ignored safely', function (string $query) {
    $division = Division::factory()->create(['sort_order' => 1]);
    $member = createMemberInDivision($division, 'Anggota Aktif');

    $this->get('/anggota?'.$query)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 1)
            ->where('members.0.id', $member->id)
            ->where('filters.division_id', null)
            ->where('total_members', 1),
        );
})->with([
    'malformed' => 'division_id=abc',
    'zero' => 'division_id=0',
    'negative' => 'division_id=-3',
    'float' => 'division_id=1.5',
    'array' => 'division_id[]=1',
    'nonexistent' => 'division_id=999999',
]);

test('gender filter returns only members matching the supported enum value', function () {
    $division = Division::factory()->create(['sort_order' => 1]);
    $male = createMemberInDivision($division, 'Anggota Ikhwan', Gender::Male);
    $female = createMemberInDivision($division, 'Anggota Akhwat', Gender::Female);

    $this->get('/anggota?gender=male')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 1)
            ->where('members.0.id', $male->id)
            ->where('members.0.gender_label', 'Ikhwan')
            ->where('filters.gender', 'male')
            ->where('pagination.total', 1),
        );

    $this->get('/anggota?gender=female')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 1)
            ->where('members.0.id', $female->id)
            ->where('members.0.gender_label', 'Akhwat')
            ->where('filters.gender', 'female')
            ->where('pagination.total', 1),
        );
});

test('invalid gender filters are ignored safely', function (string $query) {
    $division = Division::factory()->create(['sort_order' => 1]);
    createMemberInDivision($division, 'Anggota Ikhwan', Gender::Male);
    createMemberInDivision($division, 'Anggota Akhwat', Gender::Female);

    $this->get('/anggota?'.$query)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 2)
            ->where('filters.gender', null)
            ->where('pagination.total', 2),
        );
})->with([
    'unsupported value' => 'gender=other',
    'uppercase value' => 'gender=MALE',
    'array' => 'gender[]=male',
    'empty' => 'gender=',
]);

test('search matches member names and vision mission text case-insensitively', function () {
    $division = Division::factory()->create(['sort_order' => 1]);
    $nameMatch = createMemberInDivision(
        $division,
        'Rafa Aditya Nugraha',
        Gender::Male,
        'Visi: Prestasi akademik.',
    );
    $visionMatch = createMemberInDivision(
        $division,
        'Nayla Salsabila',
        Gender::Female,
        'Visi: Budaya literasi sekolah.',
    );
    createMemberInDivision(
        $division,
        'Anggota Lain',
        Gender::Male,
        'Visi: Olahraga.',
    );

    $this->get('/anggota?q=rafa')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 1)
            ->where('members.0.id', $nameMatch->id)
            ->where('filters.q', 'rafa'),
        );

    $this->get('/anggota?q=LITERASI')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 1)
            ->where('members.0.id', $visionMatch->id)
            ->where('filters.q', 'LITERASI'),
        );
});

test('search trims whitespace and ignores whitespace-only input', function () {
    $division = Division::factory()->create(['sort_order' => 1]);
    $member = createMemberInDivision($division, 'Rafa Aditya');

    $this->get('/anggota?q='.urlencode('  Rafa  '))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 1)
            ->where('members.0.id', $member->id)
            ->where('filters.q', 'Rafa'),
        );

    $this->get('/anggota?q='.urlencode('   '))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 1)
            ->where('filters.q', null),
        );
});

test('oversized search input is capped at one hundred characters', function () {
    $division = Division::factory()->create(['sort_order' => 1]);
    createMemberInDivision($division, 'Rafa Aditya');

    $response = $this->get('/anggota?q='.str_repeat('a', 150))->assertOk();
    $props = memberDirectoryProps($response);

    expect($props['filters']['q'])->toHaveLength(100)
        ->and($props['pagination']['total'])->toBe(0);
});

test('search treats percent, underscore, and the escape character literally', function (string $needle) {
    $division = Division::factory()->create(['sort_order' => 1]);
    $literalMatch = createMemberInDivision(
        $division,
        'Anggota '.$needle.' Khusus',
        Gender::Male,
        'Visi: Karakter khusus.',
    );
    createMemberInDivision(
        $division,
        'Anggota Biasa',
        Gender::Female,
        'Visi: Program biasa.',
    );

    $this->get('/anggota?q='.urlencode($needle))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 1)
            ->where('members.0.id', $literalMatch->id)
            ->where('pagination.total', 1),
        );
})->with([
    'percent' => '%',
    'underscore' => '_',
    'escape character' => '!',
]);

test('division, gender, and search filters combine with AND semantics', function () {
    $targetDivision = Division::factory()->create([
        'name' => 'Divisi Target',
        'sort_order' => 1,
    ]);
    $otherDivision = Division::factory()->create([
        'name' => 'Divisi Lain',
        'sort_order' => 2,
    ]);

    $target = createMemberInDivision(
        $targetDivision,
        'Rafa Target',
        Gender::Male,
        'Visi: Literasi sekolah.',
    );
    createMemberInDivision(
        $targetDivision,
        'Rafa Bukan Target',
        Gender::Female,
        'Visi: Literasi sekolah.',
    );
    createMemberInDivision(
        $otherDivision,
        'Rafa Divisi Lain',
        Gender::Male,
        'Visi: Literasi sekolah.',
    );
    createMemberInDivision(
        $targetDivision,
        'Nama Lain',
        Gender::Male,
        'Visi: Olahraga.',
    );

    $this->get('/anggota?division_id='.$targetDivision->id.'&gender=male&q=rafa')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 1)
            ->where('members.0.id', $target->id)
            ->where('filters.division_id', $targetDivision->id)
            ->where('filters.gender', 'male')
            ->where('filters.q', 'rafa')
            ->where('pagination.total', 1),
        );
});

test('combined filters keep search alternatives grouped within their own OR condition', function () {
    $division = Division::factory()->create(['sort_order' => 1]);
    $nameMatch = createMemberInDivision(
        $division,
        'Rafa Aditya',
        Gender::Male,
        'Visi: Olahraga.',
    );
    $visionMatch = createMemberInDivision(
        $division,
        'Nayla Salsabila',
        Gender::Male,
        'Visi: Program rafa mentoring.',
    );
    createMemberInDivision(
        $division,
        'Anggota Lain',
        Gender::Female,
        'Visi: Program rafa mentoring.',
    );

    $this->get('/anggota?division_id='.$division->id.'&gender=male&q=rafa')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 2)
            ->where('members.0.id', $nameMatch->id)
            ->where('members.1.id', $visionMatch->id)
            ->where('pagination.total', 2),
        );
});

test('empty database renders the unfiltered empty state copy', function () {
    $this->get('/anggota')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 0)
            ->where('pagination.total', 0)
            ->where('total_members', 0),
        );

    $page = file_get_contents(resource_path('js/pages/members.tsx'));

    expect($page)
        ->toContain('Belum ada anggota yang terdaftar')
        ->toContain('Direktori pengurus akan tampil di sini setelah')
        ->toContain('Tidak ada anggota yang sesuai filter')
        ->toContain('Coba ubah pilihan divisi, jenis')
        ->toContain('Reset Filter');
});

test('filters without matches render the filtered empty state', function () {
    $division = Division::factory()->create(['sort_order' => 1]);
    createMemberInDivision($division, 'Anggota Aktif', Gender::Male);

    $this->get('/anggota?q=TidakAda')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('members')
            ->has('members', 0)
            ->where('filters.q', 'TidakAda')
            ->where('pagination.total', 0)
            ->where('total_members', 1),
        );
});

test('reset link and unfiltered directory request clear all filters and pagination query params', function () {
    $division = Division::factory()->create(['sort_order' => 1]);

    foreach (range(1, 25) as $index) {
        createMemberInDivision(
            $division,
            sprintf('Anggota %02d', $index),
            $index % 2 === 0 ? Gender::Female : Gender::Male,
        );
    }

    $this->get('/anggota?division_id='.$division->id.'&gender=male&q=Anggota&page=2')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.division_id', $division->id)
            ->where('filters.gender', 'male')
            ->where('filters.q', 'Anggota'),
        );

    $resetResponse = $this->get(route('members.index'))->assertOk();

    $resetResponse->assertInertia(fn (Assert $page) => $page
        ->has('members', 12)
        ->where('filters.division_id', null)
        ->where('filters.gender', null)
        ->where('filters.q', null)
        ->where('pagination.current_page', 1)
        ->where('pagination.total', 25),
    );

    $resetProps = memberDirectoryProps($resetResponse);
    $resetUrls = collect($resetProps['pagination']['links'])
        ->pluck('url')
        ->filter()
        ->values();

    foreach ($resetUrls as $url) {
        expect($url)
            ->not->toContain('division_id=')
            ->not->toContain('gender=')
            ->not->toContain('q=');
    }

    $page = file_get_contents(resource_path('js/pages/members.tsx'));

    expect($page)
        ->toContain("router.get('/anggota', {}")
        ->toContain('resetFilters');
});

test('directory paginates members and the second page returns the next members', function () {
    $division = Division::factory()->create(['sort_order' => 1]);

    $members = collect(range(1, 13))->map(
        fn (int $index): Member => createMemberInDivision(
            $division,
            sprintf('Anggota %02d', $index),
        ),
    );

    $this->get('/anggota')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 12)
            ->where('pagination.current_page', 1)
            ->where('pagination.last_page', 2)
            ->where('pagination.per_page', 12)
            ->where('pagination.total', 13)
            ->where('pagination.from', 1)
            ->where('pagination.to', 12),
        );

    $this->get('/anggota?page=2')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 1)
            ->where('members.0.id', $members->last()->id)
            ->where('pagination.current_page', 2)
            ->where('pagination.from', 13)
            ->where('pagination.to', 13),
        );
});

test('an out of range page redirects to the last valid page with normalized filters', function () {
    $division = Division::factory()->create(['sort_order' => 1]);

    foreach (range(1, 13) as $index) {
        createMemberInDivision(
            $division,
            sprintf('Anggota %02d', $index),
            Gender::Male,
        );
    }

    $this->get('/anggota?gender=male&page=99&evil=1')
        ->assertRedirect(route('members.index', ['gender' => 'male', 'page' => 2]));
});

test('pagination links preserve only valid filters and drop unsupported parameters', function () {
    $division = Division::factory()->create([
        'name' => 'Divisi Target',
        'sort_order' => 1,
    ]);
    Division::factory()->create(['name' => 'Divisi Lain', 'sort_order' => 2]);

    foreach (range(1, 13) as $index) {
        createMemberInDivision(
            $division,
            sprintf('Rafa Anggota %02d', $index),
            Gender::Male,
        );
    }

    $query = http_build_query([
        'division_id' => $division->id,
        'gender' => 'male',
        'q' => 'Rafa',
        'page' => 1,
        'evil' => 'unexpected',
        'division_id_invalid' => 'ignored',
    ]);

    $response = $this->get('/anggota?'.$query)->assertOk();
    $props = memberDirectoryProps($response);

    expect($props['pagination']['last_page'])->toBe(2);

    $pageUrls = collect($props['pagination']['links'])
        ->pluck('url')
        ->filter()
        ->values();

    expect($pageUrls)->not->toBeEmpty();

    foreach ($pageUrls as $url) {
        expect($url)
            ->toContain('division_id='.$division->id)
            ->toContain('gender=male')
            ->toContain('q=Rafa')
            ->not->toContain('evil=')
            ->not->toContain('division_id_invalid');
    }

    $this->get('/anggota?division_id=abc&gender=other&q=rafa&evil=1&page=2')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.division_id', null)
            ->where('filters.gender', null)
            ->where('filters.q', 'rafa'),
        );
});

test('anggota page does not expose finance transactions or administrator information', function () {
    FinanceTransaction::factory()->create([
        'description' => 'Rahasia transaksi kas OSIS',
        'amount' => 987654321,
    ]);

    $administrator = User::factory()->create([
        'name' => 'Administrator Rahasia',
        'username' => 'admin.rahasia',
        'email' => 'admin.rahasia@example.test',
    ]);

    $division = Division::factory()->create(['sort_order' => 1]);
    createMemberInDivision($division, 'Anggota Publik');

    $response = $this->get('/anggota')->assertOk();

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

test('anggota page query count stays bounded as members grow', function () {
    $division = Division::factory()->create(['sort_order' => 1]);

    $measure = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get('/anggota')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('members'));

        $count = DB::getQueryLog();
        DB::disableQueryLog();

        return count($count);
    };

    Member::factory()->count(3)->create(['division_id' => $division->id]);
    $smallDatasetQueries = $measure();

    Member::factory()->count(40)->create(['division_id' => $division->id]);
    $largeDatasetQueries = $measure();

    expect($largeDatasetQueries)->toBe($smallDatasetQueries)
        ->and($largeDatasetQueries)->toBeLessThanOrEqual(8);
});

test('member card, detail modal, and directory page keep the reusable contracts', function () {
    $page = file_get_contents(resource_path('js/pages/members.tsx'));
    $card = file_get_contents(resource_path('js/components/member-card.tsx'));
    $modal = file_get_contents(resource_path('js/components/member-detail-modal.tsx'));

    expect($page)
        ->toContain("import MemberCard from '@/components/member-card';")
        ->toContain("import MemberDetailModal from '@/components/member-detail-modal';")
        ->toContain("import type { PublicMember } from '@/types';")
        ->toContain('<MemberCard')
        ->not->toContain('variant="compact"')
        ->toContain('returnFocusTo={openerRef.current}')
        ->toContain('setSelectedMember')
        ->toContain('htmlFor="member-search"')
        ->toContain('placeholder="Cari nama atau visi misi..."')
        ->toContain('aria-pressed')
        ->toContain('Menampilkan')
        ->toContain("router.get('/anggota'")
        ->toContain('DirectoryPagination')
        ->toContain('FadeUp');

    expect($card)->toContain("type MemberCardVariant = 'compact' | 'grid'");
    expect($modal)->toContain('returnFocusTo');
});
