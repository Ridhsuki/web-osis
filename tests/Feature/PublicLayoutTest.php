<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia;

test('public fonts are self-hosted WOFF2 files with their OFL licenses', function () {
    $assets = [
        'fonts/inter/InterVariable.woff2',
        'fonts/inter/LICENSE.txt',
        'fonts/plus-jakarta-sans/PlusJakartaSans-Variable.woff2',
        'fonts/plus-jakarta-sans/OFL.txt',
    ];

    foreach ($assets as $asset) {
        expect(public_path($asset))->toBeFile();
    }

    expect(file_get_contents(public_path('fonts/inter/LICENSE.txt')))
        ->toContain('SIL Open Font License, Version 1.1')
        ->and(file_get_contents(public_path('fonts/plus-jakarta-sans/OFL.txt')))
        ->toContain('SIL Open Font License, Version 1.1');
});

test('font declarations use the tracked local files and swap display', function () {
    $appCss = file_get_contents(resource_path('css/app.css'));

    expect($appCss)
        ->toContain("@font-face {\n    font-family: 'Inter';")
        ->toContain("src: url('/fonts/inter/InterVariable.woff2') format('woff2');")
        ->toContain("@font-face {\n    font-family: 'Plus Jakarta Sans';")
        ->toContain(
            "src: url('/fonts/plus-jakarta-sans/PlusJakartaSans-Variable.woff2')\n        format('woff2');",
        )
        ->and(substr_count($appCss, 'font-display: swap;'))->toBe(2);
});

test('body font preload points to the same file as the font declaration', function () {
    $appBlade = file_get_contents(resource_path('views/app.blade.php'));
    $appCss = file_get_contents(resource_path('css/app.css'));

    expect($appBlade)
        ->toContain(
            '<link
            rel="preload"
            href="/fonts/inter/InterVariable.woff2"
            as="font"
            type="font/woff2"
            crossorigin
        />',
        )
        ->not->toContain('@fonts');

    expect($appCss)->toContain("url('/fonts/inter/InterVariable.woff2')");
});

test('root template preloads the body font and no external font service', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('href="/fonts/inter/InterVariable.woff2"', false)
        ->assertSee('as="font"', false)
        ->assertSee('type="font/woff2"', false)
        ->assertDontSee('fonts.googleapis.com', false)
        ->assertDontSee('fonts.bunny.net', false);
});

test('frontend sources contain no external font dependency', function () {
    $sources = [
        'css' => file_get_contents(resource_path('css/app.css')),
        'blade' => file_get_contents(resource_path('views/app.blade.php')),
        'vite' => file_get_contents(base_path('vite.config.ts')),
    ];

    foreach ($sources as $source) {
        expect(strtolower($source))
            ->not->toContain('fonts.googleapis.com')
            ->not->toContain('fonts.gstatic.com')
            ->not->toContain('fonts.bunny.net');
    }

    expect($sources['vite'])
        ->not->toContain('laravel-vite-plugin/fonts')
        ->not->toContain('bunny(');
});

test('public design tokens match the approved prototype values', function () {
    $appCss = file_get_contents(resource_path('css/app.css'));

    $tokens = [
        '--color-brand: #0066ff;',
        '--color-brand-hover: #0052cc;',
        '--color-brand-soft: #eff6ff;',
        '--color-surface: #f4f6f9;',
        '--color-ink: #0f172a;',
        '--color-ink-muted: #64748b;',
        '--color-footer: #11151c;',
    ];

    expect(strtolower($appCss))->toContain(...$tokens);

    expect($appCss)
        ->toContain("--font-display:\n        'Plus Jakarta Sans'")
        ->toContain("'Inter', ui-sans-serif, system-ui, sans-serif");
});

test('public layout maps public pages while auth, settings, and admin stay outside', function () {
    $app = file_get_contents(resource_path('js/app.tsx'));

    expect($app)
        ->toContain("import PublicLayout from '@/layouts/public-layout';")
        ->toContain("case name.startsWith('auth/'):\n                return AuthLayout;")
        ->toContain(
            "case name.startsWith('settings/'):\n                return [AppLayout, SettingsLayout];",
        )
        ->toContain("case name.startsWith('admin/'):\n                return AdminLayout;")
        ->toContain("default:\n                return PublicLayout;");
});

test('public navigation targets only approved public paths', function () {
    $navigation = file_get_contents(
        resource_path('js/lib/public-navigation.ts'),
    );

    expect($navigation)
        ->toContain("{ label: 'Beranda', href: '/' }")
        ->toContain("{ label: 'Divisi', href: '/divisi' }")
        ->toContain("{ label: 'Anggota', href: '/anggota' }")
        ->toContain("{ label: 'Berita', href: '/berita' }")
        ->toContain("{ label: 'Galeri', href: '/galeri' }")
        ->not->toContain('/admin')
        ->not->toContain('/login')
        ->not->toContain('http');
});

test('navbar exposes accessible landmarks, menu state, and escape handling', function () {
    $navbar = file_get_contents(
        resource_path('js/components/public-navbar.tsx'),
    );

    expect($navbar)
        ->toContain('<header')
        ->toContain('<nav')
        ->toContain('aria-label="Navigasi utama"')
        ->toContain('aria-label="Navigasi seluler"')
        ->toContain('type="button"')
        ->toContain('aria-expanded={isMenuOpen}')
        ->toContain('aria-controls="public-mobile-navigation"')
        ->toContain('id="public-mobile-navigation"')
        ->toContain("event.key !== 'Escape'")
        ->toContain('toggleButtonRef.current?.focus()')
        ->toContain("aria-current={active ? 'page' : undefined}")
        ->toContain("from '@/routes/admin'")
        ->toContain('isAuthenticatedAdmin &&')
        ->toContain('Admin Dashboard')
        ->not->toContain('/login')
        ->not->toContain('Login Admin');
});

test('public pages share null auth user for guests and authenticated user for admins while keeping admin guarded', function () {
    $publicRoutes = [
        route('home'),
        route('divisions.index'),
        route('members.index'),
        route('news.index'),
        route('gallery.index'),
    ];

    foreach ($publicRoutes as $url) {
        $this->get($url)
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('auth.user', null),
            );
    }

    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

    $admin = User::factory()->create([
        'name' => 'Admin OSIS',
        'username' => 'admin.osis',
    ]);

    foreach ($publicRoutes as $url) {
        $this->actingAs($admin)
            ->get($url)
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('auth.user.username', 'admin.osis')
                ->missing('auth.user.password'),
            );
    }
});

test('public footer renders organization identity and navigation without invented links', function () {
    $footer = file_get_contents(
        resource_path('js/components/public-footer.tsx'),
    );

    expect($footer)
        ->toContain('<footer')
        ->toContain('BrandMark')
        ->toContain('publicFooterNavigation')
        ->toContain('Hak Cipta Dilindungi')
        ->not->toContain('/admin')
        ->not->toContain('Login Administrator')
        ->not->toContain('instagram')
        ->not->toContain('facebook')
        ->not->toContain('mailto:')
        ->not->toContain('tel:');
});

test('public primitives keep reduced motion, safe images, and semantic headings', function () {
    $fadeUp = file_get_contents(
        resource_path('js/components/fade-up.tsx'),
    );
    $smartImage = file_get_contents(
        resource_path('js/components/smart-image.tsx'),
    );
    $sectionHeading = file_get_contents(
        resource_path('js/components/section-heading.tsx'),
    );
    $pageHeading = file_get_contents(
        resource_path('js/components/page-heading.tsx'),
    );

    expect($fadeUp)
        ->toContain("window.matchMedia('(prefers-reduced-motion: reduce)').matches")
        ->toContain('motion-reduce:transition-none')
        ->toContain('motion-reduce:opacity-100')
        ->toContain('IntersectionObserver');

    expect($smartImage)
        ->toContain(
            "export const SMART_IMAGE_FALLBACK = '/images/image-placeholder.svg';",
        )
        ->toContain('resolvedSource !== SMART_IMAGE_FALLBACK')
        ->toContain('setFailedSource(src ?? null)')
        ->not->toContain('placehold.co')
        ->not->toContain('https://');

    expect(public_path('images/image-placeholder.svg'))->toBeFile();

    expect($sectionHeading)
        ->toContain("as?: 'h2' | 'h3'")
        ->toContain('<Heading')
        ->and($pageHeading)->toContain('<h1');
});
