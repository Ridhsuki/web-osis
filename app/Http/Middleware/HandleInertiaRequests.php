<?php

namespace App\Http\Middleware;

use App\Actions\Search\BuildPublicSearchIndex;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * Public route names that render inside PublicLayout and receive the shared search index.
     *
     * @var list<string>
     */
    private const array PUBLIC_SEARCH_ROUTES = [
        'home',
        'divisions.index',
        'members.index',
        'news.index',
        'news.show',
        'gallery.index',
    ];

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        $shared = [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user !== null ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                ] : null,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];

        if ($this->shouldSharePublicSearch($request)) {
            $shared['publicSearch'] = fn (): array => app(BuildPublicSearchIndex::class)->handle();
        }

        return $shared;
    }

    /**
     * Determine whether the request targets a public page that renders PublicNavbar.
     */
    private function shouldSharePublicSearch(Request $request): bool
    {
        return $request->routeIs(self::PUBLIC_SEARCH_ROUTES);
    }
}
