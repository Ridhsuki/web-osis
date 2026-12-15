<?php

use App\Models\Division;
use App\Models\FinanceTransaction;
use App\Models\GalleryItem;
use App\Models\HomepageMedia;
use App\Models\Member;
use App\Models\NewsArticle;
use App\Models\Pillar;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

dataset('adminRoutes', [
    'admin dashboard' => ['GET', 'admin.dashboard', 'admin', 'admin/dashboard'],
    'admin homepage media' => ['GET', 'admin.homepage-media.index', 'admin/beranda-media', 'admin/homepage-media/index'],
    'admin pillars' => ['GET', 'admin.pillars.index', 'admin/pilar', 'admin/pillars/index'],
    'admin divisions' => ['GET', 'admin.divisions.index', 'admin/divisi', 'admin/divisions/index'],
    'admin members' => ['GET', 'admin.members.index', 'admin/anggota', 'admin/members/index'],
    'admin news' => ['GET', 'admin.news.index', 'admin/berita', 'admin/news/index'],
    'admin gallery' => ['GET', 'admin.gallery.index', 'admin/galeri', 'admin/gallery/index'],
    'admin finance' => ['GET', 'admin.finance.index', 'admin/dana-osis', 'admin/finance/index'],
]);

dataset('adminAllRoutes', [
    'dashboard' => ['GET', 'admin.dashboard', null],
    'homepage media index' => ['GET', 'admin.homepage-media.index', null],
    'homepage media store' => ['POST', 'admin.homepage-media.store', null],
    'homepage media update put' => ['PUT', 'admin.homepage-media.update', 'homepageMedia'],
    'homepage media update patch' => ['PATCH', 'admin.homepage-media.update', 'homepageMedia'],
    'homepage media destroy' => ['DELETE', 'admin.homepage-media.destroy', 'homepageMedia'],
    'homepage media activate' => ['POST', 'admin.homepage-media.activate', 'homepageMedia'],
    'pillars index' => ['GET', 'admin.pillars.index', null],
    'pillars store' => ['POST', 'admin.pillars.store', null],
    'pillars update put' => ['PUT', 'admin.pillars.update', 'pillar'],
    'pillars update patch' => ['PATCH', 'admin.pillars.update', 'pillar'],
    'pillars destroy' => ['DELETE', 'admin.pillars.destroy', 'pillar'],
    'divisions index' => ['GET', 'admin.divisions.index', null],
    'divisions store' => ['POST', 'admin.divisions.store', null],
    'divisions update put' => ['PUT', 'admin.divisions.update', 'division'],
    'divisions update patch' => ['PATCH', 'admin.divisions.update', 'division'],
    'divisions destroy' => ['DELETE', 'admin.divisions.destroy', 'division'],
    'members index' => ['GET', 'admin.members.index', null],
    'members store' => ['POST', 'admin.members.store', null],
    'members update put' => ['PUT', 'admin.members.update', 'member'],
    'members update patch' => ['PATCH', 'admin.members.update', 'member'],
    'members destroy' => ['DELETE', 'admin.members.destroy', 'member'],
    'news index' => ['GET', 'admin.news.index', null],
    'news store' => ['POST', 'admin.news.store', null],
    'news update put' => ['PUT', 'admin.news.update', 'newsArticle'],
    'news update patch' => ['PATCH', 'admin.news.update', 'newsArticle'],
    'news destroy' => ['DELETE', 'admin.news.destroy', 'newsArticle'],
    'gallery index' => ['GET', 'admin.gallery.index', null],
    'gallery store' => ['POST', 'admin.gallery.store', null],
    'gallery update put' => ['PUT', 'admin.gallery.update', 'galleryItem'],
    'gallery update patch' => ['PATCH', 'admin.gallery.update', 'galleryItem'],
    'gallery destroy' => ['DELETE', 'admin.gallery.destroy', 'galleryItem'],
    'finance index' => ['GET', 'admin.finance.index', null],
    'finance store' => ['POST', 'admin.finance.store', null],
    'finance update put' => ['PUT', 'admin.finance.update', 'financeTransaction'],
    'finance update patch' => ['PATCH', 'admin.finance.update', 'financeTransaction'],
    'finance destroy' => ['DELETE', 'admin.finance.destroy', 'financeTransaction'],
]);

function adminRouteBinding(string $parameter): Model
{
    return match ($parameter) {
        'homepageMedia' => HomepageMedia::factory()->hero()->create(),
        'pillar' => Pillar::factory()->create(),
        'division' => Division::factory()->create(),
        'member' => Member::factory()->create(),
        'newsArticle' => NewsArticle::factory()->create(),
        'galleryItem' => GalleryItem::factory()->create(),
        'financeTransaction' => FinanceTransaction::factory()->create(),
        default => throw new InvalidArgumentException("Unknown admin route parameter [{$parameter}]."),
    };
}

/**
 * Resolve route-model-binding parameters for an admin route entry.
 *
 * @return array<string, Model>
 */
function adminRouteParameters(?string $parameter): array
{
    return $parameter === null ? [] : [$parameter => adminRouteBinding($parameter)];
}

test('guests are redirected to login for every admin route in the inventory', function (string $method, string $routeName, ?string $parameter) {
    $this->call($method, route($routeName, adminRouteParameters($parameter)))
        ->assertRedirect(route('login'));
})->with('adminAllRoutes');

test('authenticated administrators reach every admin route without being redirected to login', function (string $method, string $routeName, ?string $parameter) {
    Storage::fake('public');

    $user = User::factory()->withoutEmail()->create();

    $response = $this->actingAs($user)
        ->call($method, route($routeName, adminRouteParameters($parameter)));

    if ($method === 'GET') {
        $response->assertOk();

        return;
    }

    $response->assertRedirect();

    expect($response->headers->get('Location'))->not->toBe(route('login'));
})->with('adminAllRoutes');

test('guests are redirected to login for every admin route', function (string $method, string $routeName, string $expectedUri) {
    $route = Route::getRoutes()->getByName($routeName);

    expect($route)->not->toBeNull()
        ->and($route?->uri())->toBe($expectedUri);

    $response = $this->call($method, route($routeName));

    $response->assertRedirect(route('login'));
})->with('adminRoutes');

test('authenticated administrators can access every admin route without email verification', function (string $method, string $routeName, string $expectedUri, string $component) {
    $user = User::factory()->withoutEmail()->create();

    $response = $this->actingAs($user)->call($method, route($routeName));

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('name', config('app.name')),
        );
})->with('adminRoutes');

test('every admin route has auth middleware, admin prefixing, and no verified middleware', function () {
    $adminRoutes = collect(Route::getRoutes()->getRoutes())
        ->filter(function (RoutingRoute $route): bool {
            $uri = $route->uri();
            $name = (string) $route->getName();

            return $uri === 'admin'
                || str_starts_with($uri, 'admin/')
                || str_starts_with($name, 'admin.');
        })
        ->values();

    expect($adminRoutes->map(fn (RoutingRoute $route): ?string => $route->getName())->all())
        ->toBe([
            'admin.dashboard',
            'admin.homepage-media.index',
            'admin.homepage-media.store',
            'admin.homepage-media.update',
            'admin.homepage-media.destroy',
            'admin.homepage-media.activate',
            'admin.pillars.index',
            'admin.pillars.store',
            'admin.pillars.update',
            'admin.pillars.destroy',
            'admin.divisions.index',
            'admin.divisions.store',
            'admin.divisions.update',
            'admin.divisions.destroy',
            'admin.members.index',
            'admin.members.store',
            'admin.members.update',
            'admin.members.destroy',
            'admin.news.index',
            'admin.news.store',
            'admin.news.update',
            'admin.news.destroy',
            'admin.gallery.index',
            'admin.gallery.store',
            'admin.gallery.update',
            'admin.gallery.destroy',
            'admin.finance.index',
            'admin.finance.store',
            'admin.finance.update',
            'admin.finance.destroy',
        ]);

    $expectedMethods = [
        'admin.dashboard' => ['GET', 'HEAD'],
        'admin.homepage-media.index' => ['GET', 'HEAD'],
        'admin.homepage-media.store' => ['POST'],
        'admin.homepage-media.update' => ['PUT', 'PATCH'],
        'admin.homepage-media.destroy' => ['DELETE'],
        'admin.homepage-media.activate' => ['POST'],
        'admin.pillars.index' => ['GET', 'HEAD'],
        'admin.pillars.store' => ['POST'],
        'admin.pillars.update' => ['PUT', 'PATCH'],
        'admin.pillars.destroy' => ['DELETE'],
        'admin.divisions.index' => ['GET', 'HEAD'],
        'admin.divisions.store' => ['POST'],
        'admin.divisions.update' => ['PUT', 'PATCH'],
        'admin.divisions.destroy' => ['DELETE'],
        'admin.members.index' => ['GET', 'HEAD'],
        'admin.members.store' => ['POST'],
        'admin.members.update' => ['PUT', 'PATCH'],
        'admin.members.destroy' => ['DELETE'],
        'admin.news.index' => ['GET', 'HEAD'],
        'admin.news.store' => ['POST'],
        'admin.news.update' => ['PUT', 'PATCH'],
        'admin.news.destroy' => ['DELETE'],
        'admin.gallery.index' => ['GET', 'HEAD'],
        'admin.gallery.store' => ['POST'],
        'admin.gallery.update' => ['PUT', 'PATCH'],
        'admin.gallery.destroy' => ['DELETE'],
        'admin.finance.index' => ['GET', 'HEAD'],
        'admin.finance.store' => ['POST'],
        'admin.finance.update' => ['PUT', 'PATCH'],
        'admin.finance.destroy' => ['DELETE'],
    ];

    foreach ($adminRoutes as $route) {
        $middleware = $route->gatherMiddleware();

        expect($route->uri())->toStartWith('admin')
            ->and($route->getName())->toStartWith('admin.')
            ->and($route->methods())->toBe($expectedMethods[$route->getName()])
            ->and($middleware)->toContain('web')
            ->and($middleware)->toContain('auth')
            ->and($middleware)->not->toContain('verified');
    }
});

test('successful login redirects to and renders the admin dashboard', function () {
    $user = User::factory()->create([
        'username' => 'osis.guard',
    ]);

    $this->followingRedirects()
        ->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'password',
        ])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('auth.user.username', 'osis.guard')
            ->where('name', config('app.name')),
        );

    $this->assertAuthenticatedAs($user);
});

test('authenticated user visiting login is redirected to the working admin dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->followingRedirects()
        ->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard'),
        );
});
