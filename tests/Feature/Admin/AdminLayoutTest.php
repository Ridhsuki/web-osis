<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

test('logout is available only through the POST route', function () {
    $user = User::factory()->create();

    expect(Route::getRoutes()->getByName('logout')?->methods())
        ->toContain('POST')
        ->not->toContain('GET');

    $this->actingAs($user)
        ->get('/logout')
        ->assertStatus(405);

    $this->assertAuthenticatedAs($user);
});

test('admin logout through POST invalidates the session', function () {
    $user = User::factory()->create();

    $this->actingAs($user);
    $sessionId = session()->getId();

    $this->post(route('logout'))
        ->assertRedirect('/');

    $this->assertGuest();
    expect(session()->getId())->not->toBe($sessionId);
});

test('the admin session still reaches account settings routes', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk();

    expect(route('profile.edit', absolute: false))->toBe('/settings/profile');
});

test('the shared admin payload exposes only the approved user fields', function () {
    $user = User::factory()->create([
        'name' => 'Admin Terbatas',
        'username' => 'admin.terbatas',
        'email' => 'admin@example.test',
    ]);

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('auth.user', fn (Assert $authUser) => $authUser
                ->hasAll(['id', 'name', 'username', 'email'])
                ->missing('password')
                ->missing('two_factor_secret')
                ->missing('two_factor_recovery_codes')
                ->missing('remember_token')
                ->etc(),
            ),
        );
});

test('public pages remain accessible without authentication while admin stays guarded', function () {
    $this->get(route('home'))->assertOk();
    $this->get(route('members.index'))->assertOk();
    $this->get(route('news.index'))->assertOk();
    $this->get(route('gallery.index'))->assertOk();

    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});

test('each quick action destination maps to a registered authenticated admin route', function () {
    $user = User::factory()->create();

    $expectedTargets = [
        'divisionsIndex.url()' => ['name' => 'admin.divisions.index', 'uri' => 'admin/divisi', 'component' => 'admin/divisions/index', 'key' => null],
        'membersIndex.url()' => ['name' => 'admin.members.index', 'uri' => 'admin/anggota', 'component' => 'admin/members/index', 'key' => null],
        'newsIndex.url()' => ['name' => 'admin.news.index', 'uri' => 'admin/berita', 'component' => 'admin/news/index', 'key' => null],
        'galleryIndex.url()' => ['name' => 'admin.gallery.index', 'uri' => 'admin/galeri', 'component' => 'admin/gallery/index', 'key' => null],
        'homepageMediaIndex.url()' => ['name' => 'admin.homepage-media.index', 'uri' => 'admin/beranda-media', 'component' => 'admin/homepage-media/index', 'key' => null],
    ];

    $navigationSource = file_get_contents(resource_path('js/lib/admin-navigation.ts'));
    $dashboardSource = file_get_contents(resource_path('js/pages/admin/dashboard.tsx'));

    expect($navigationSource)->not->toBeFalse()
        ->and($dashboardSource)->not->toBeFalse()
        ->and($navigationSource)->not->toContain("href: '#'")
        ->and($dashboardSource)->not->toContain('href="#"')
        ->and($dashboardSource)->toContain('<Link')
        ->and($dashboardSource)->toContain('href={action.href}');

    foreach ($expectedTargets as $helperCall => $target) {
        expect($navigationSource)->toContain($helperCall);

        $route = Route::getRoutes()->getByName($target['name']);

        expect($route)->not->toBeNull()
            ->and($route?->uri())->toBe($target['uri'])
            ->and($route?->methods())->toBe(['GET', 'HEAD'])
            ->and($route?->gatherMiddleware())->toContain('auth');

        $this->get(route($target['name']))->assertRedirect(route('login'));
    }

    foreach ($expectedTargets as $target) {
        $this->actingAs($user)
            ->get(route($target['name']))
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($target): void {
                $page->component($target['component']);

                if ($target['key'] !== null) {
                    $page->where('module.key', $target['key']);
                }
            });
    }
});

test('shared sheet component keeps default close button behavior for existing consumers', function () {
    $sheetSource = file_get_contents(resource_path('js/components/ui/sheet.tsx'));
    $appHeaderSource = file_get_contents(resource_path('js/components/app-header.tsx'));
    $adminLayoutSource = file_get_contents(resource_path('js/layouts/admin-layout.tsx'));

    expect($sheetSource)
        ->toContain('showCloseButton = true')
        ->toContain('{showCloseButton && (')
        ->and($appHeaderSource)->toContain('<SheetContent')
        ->and($appHeaderSource)->not->toContain('showCloseButton={false}')
        ->and($adminLayoutSource)->toContain('showCloseButton={false}')
        ->and($adminLayoutSource)->toContain('<SheetClose asChild>');
});

test('admin navigation uses exact prototype labels and admin layout supports reduced-motion transitions', function () {
    $navigationSource = file_get_contents(resource_path('js/lib/admin-navigation.ts'));
    $navigationComponent = file_get_contents(resource_path('js/components/admin-navigation.tsx'));
    $adminLayoutSource = file_get_contents(resource_path('js/layouts/admin-layout.tsx'));
    $appCss = file_get_contents(resource_path('css/app.css'));

    expect($navigationSource)->not->toBeFalse()
        ->and($navigationSource)->toContain("label: 'Ringkasan Dashboard'")
        ->and($navigationSource)->toContain("label: 'Dana & Keuangan OSIS'")
        ->and($navigationSource)->toContain("label: 'Foto Beranda'")
        ->and($navigationSource)->toContain("label: 'Pilar Organisasi'")
        ->and($navigationSource)->toContain("label: 'Pengelolaan Divisi'")
        ->and($navigationSource)->toContain("label: 'Pengelolaan Anggota'")
        ->and($navigationSource)->toContain("label: 'Pengelolaan Berita'")
        ->and($navigationSource)->toContain("label: 'Pengelolaan Galeri'")
        ->and($navigationComponent)->not->toContain('count')
        ->and($navigationComponent)->toContain('motion-reduce:transition-none')
        ->and($adminLayoutSource)->toContain('animate-admin-page-enter')
        ->and($adminLayoutSource)->toContain('motion-reduce:animate-none')
        ->and($appCss)->toContain('@keyframes adminPageEnter')
        ->and($appCss)->toContain('prefers-reduced-motion: no-preference')
        ->and($appCss)->toContain('::selection');
});
