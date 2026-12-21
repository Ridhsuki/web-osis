<?php

namespace App\Http\Middleware;

use App\Actions\Search\BuildPublicSearchIndex;
use App\Actions\Seo\BuildSeoMetadata;
use Closure;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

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
     * Public route names currently marked non-indexable due to student/member privacy boundaries.
     *
     * @var list<string>
     */
    private const array NOINDEX_PUBLIC_ROUTES = [
        'divisions.index',
        'members.index',
    ];

    /**
     * Named private/authentication routes that must always emit noindex, nofollow.
     *
     * @var list<string>
     */
    private const array PRIVATE_ROUTE_PATTERNS = [
        'login',
        'login.*',
        'logout',
        'two-factor.*',
        'password.*',
        'profile.*',
        'security.*',
        'user-password.*',
        'admin.*',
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
     * Handle the incoming request and attach X-Robots-Tag headers to non-indexable responses.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = parent::handle($request, $next);

        $robotsDirective = $this->resolveRobotsDirective($request);

        if ($robotsDirective !== null && ! $response->headers->has('X-Robots-Tag')) {
            $response->headers->set('X-Robots-Tag', $robotsDirective);
        }

        return $response;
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
            'seo' => fn (): array => app(BuildSeoMetadata::class)->forRequest($request),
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

    /**
     * Resolve the X-Robots-Tag header directive for non-indexable routes.
     */
    private function resolveRobotsDirective(Request $request): ?string
    {
        if ($request->routeIs(self::NOINDEX_PUBLIC_ROUTES)) {
            return 'noindex, follow';
        }

        if (
            $request->routeIs(self::PRIVATE_ROUTE_PATTERNS)
            || $request->is('admin', 'admin/*', 'settings', 'settings/*', 'login', 'two-factor-challenge', 'user/*')
        ) {
            return 'noindex, nofollow';
        }

        return null;
    }
}
