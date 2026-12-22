<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <style>
            html {
                background-color: oklch(1 0 0);
            }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png" sizes="180x180">

        <link
            rel="preload"
            href="/fonts/inter/InterVariable.woff2"
            as="font"
            type="font/woff2"
            crossorigin
        />

        @php
            $appName = config('app.name', 'OSIS SMP Baitul Quran Yogyakarta');
            $seo = data_get($page ?? [], 'props.seo');
            $seoTitle = is_array($seo) && is_string($seo['full_title'] ?? null) && $seo['full_title'] !== ''
                ? $seo['full_title']
                : $appName;
            $seoDescription = is_array($seo) ? ($seo['description'] ?? null) : "Website resmi {$appName}.";
            $seoRobots = is_array($seo) && is_string($seo['robots'] ?? null) && $seo['robots'] !== ''
                ? $seo['robots']
                : 'noindex, nofollow';
            $seoCanonical = is_array($seo) ? ($seo['canonical'] ?? null) : null;
            $seoOg = is_array($seo) && is_array($seo['og'] ?? null) ? $seo['og'] : null;
            $seoTwitter = is_array($seo) && is_array($seo['twitter'] ?? null) ? $seo['twitter'] : null;
            $seoPreloadImage = is_array($seo) && is_string($seo['preload_image'] ?? null) && $seo['preload_image'] !== ''
                ? $seo['preload_image']
                : null;

            $seoBreadcrumbs = [];

            if (is_array($seo) && is_array($seo['breadcrumbs'] ?? null)) {
                foreach ($seo['breadcrumbs'] as $breadcrumb) {
                    if (
                        is_array($breadcrumb)
                        && is_string($breadcrumb['label'] ?? null)
                        && is_string($breadcrumb['url'] ?? null)
                        && $breadcrumb['label'] !== ''
                        && $breadcrumb['url'] !== ''
                    ) {
                        $seoBreadcrumbs[] = [
                            'label' => $breadcrumb['label'],
                            'url' => $breadcrumb['url'],
                        ];
                    }
                }
            }

            $breadcrumbJsonLd = null;

            if ($seoBreadcrumbs !== []) {
                $breadcrumbItems = [];

                foreach ($seoBreadcrumbs as $index => $breadcrumb) {
                    $breadcrumbItems[] = [
                        '@type' => 'ListItem',
                        'position' => $index + 1,
                        'name' => $breadcrumb['label'],
                        'item' => $breadcrumb['url'],
                    ];
                }

                $encodedBreadcrumbs = json_encode(
                    [
                        '@context' => 'https://schema.org',
                        '@type' => 'BreadcrumbList',
                        'itemListElement' => $breadcrumbItems,
                    ],
                    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
                );

                if (is_string($encodedBreadcrumbs)) {
                    $breadcrumbJsonLd = $encodedBreadcrumbs;
                }
            }
        @endphp

        @if ($seoPreloadImage !== null)
            <link
                rel="preload"
                href="{{ $seoPreloadImage }}"
                as="image"
                fetchpriority="high"
            />
        @endif

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title data-inertia="">{{ $seoTitle }}</title>
            <meta
                data-inertia="application-name"
                name="application-name"
                content="{{ $appName }}"
            />
            @if (is_string($seoDescription) && $seoDescription !== '')
                <meta
                    data-inertia="description"
                    name="description"
                    content="{{ $seoDescription }}"
                />
            @endif
            <meta
                data-inertia="robots"
                name="robots"
                content="{{ $seoRobots }}"
            />
            @if (is_string($seoCanonical) && $seoCanonical !== '')
                <link
                    data-inertia="canonical"
                    rel="canonical"
                    href="{{ $seoCanonical }}"
                />
            @endif
            @if ($seoOg !== null)
                <meta data-inertia="og:title" property="og:title" content="{{ $seoOg['title'] }}" />
                <meta data-inertia="og:description" property="og:description" content="{{ $seoOg['description'] }}" />
                <meta data-inertia="og:type" property="og:type" content="{{ $seoOg['type'] }}" />
                <meta data-inertia="og:url" property="og:url" content="{{ $seoOg['url'] }}" />
                <meta data-inertia="og:image" property="og:image" content="{{ $seoOg['image'] }}" />
                <meta data-inertia="og:site_name" property="og:site_name" content="{{ $seoOg['site_name'] }}" />
                <meta data-inertia="og:locale" property="og:locale" content="{{ $seoOg['locale'] }}" />
                @if (is_string($seoOg['published_time'] ?? null) && $seoOg['published_time'] !== '')
                    <meta data-inertia="article:published_time" property="article:published_time" content="{{ $seoOg['published_time'] }}" />
                @endif
            @endif
            @if ($seoTwitter !== null)
                <meta data-inertia="twitter:card" name="twitter:card" content="{{ $seoTwitter['card'] }}" />
                <meta data-inertia="twitter:title" name="twitter:title" content="{{ $seoTwitter['title'] }}" />
                <meta data-inertia="twitter:description" name="twitter:description" content="{{ $seoTwitter['description'] }}" />
                <meta data-inertia="twitter:image" name="twitter:image" content="{{ $seoTwitter['image'] }}" />
            @endif
            @if (is_string($breadcrumbJsonLd))
                <script data-inertia="breadcrumb-jsonld" type="application/ld+json">{!! $breadcrumbJsonLd !!}</script>
            @endif
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
