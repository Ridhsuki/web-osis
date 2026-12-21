<?php

use App\Models\NewsArticle;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Parse raw HTTP HTML `<head>` JSON-LD scripts using DOMDocument/DOMXPath so
 * tests verify crawler-visible structured data without client hydration.
 *
 * @return list<array{type: string, inertia: string|null, content: string}>
 */
function parseSemanticJsonLdScripts(string $html): array
{
    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $xpath = new DOMXPath($dom);
    $scripts = [];

    foreach ($xpath->query('//head/script[@type="application/ld+json"]') ?: [] as $node) {
        if (! $node instanceof DOMElement) {
            continue;
        }

        $scripts[] = [
            'type' => $node->getAttribute('type'),
            'inertia' => $node->hasAttribute('data-inertia') ? $node->getAttribute('data-inertia') : null,
            'content' => $node->textContent,
        ];
    }

    return $scripts;
}

beforeEach(function () {
    config([
        'app.url' => 'https://osis.smpbq.sch.id',
        'inertia.ssr.enabled' => false,
    ]);
});

test('news detail emits one breadcrumb list json-ld script in initial html', function () {
    $article = NewsArticle::factory()->create([
        'title' => 'Rapat "Kerja" & Evaluasi <strong>OSIS</strong>',
        'slug' => 'rapat-kerja-evaluasi-osis',
        'content' => "<p>Paragraf pembuka.</p>\n<script>alert('xss')</script>",
    ]);

    $response = $this->get(route('news.show', $article, absolute: false))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('news/show')
            ->has('seo.breadcrumbs', 3)
            ->where('seo.breadcrumbs.0.label', 'Beranda')
            ->where('seo.breadcrumbs.0.href', '/')
            ->where('seo.breadcrumbs.0.url', 'https://osis.smpbq.sch.id/')
            ->where('seo.breadcrumbs.1.label', 'Berita')
            ->where('seo.breadcrumbs.1.href', '/berita')
            ->where('seo.breadcrumbs.1.url', 'https://osis.smpbq.sch.id/berita')
            ->where('seo.breadcrumbs.2.label', 'Rapat "Kerja" & Evaluasi OSIS')
            ->where('seo.breadcrumbs.2.href', '/berita/rapat-kerja-evaluasi-osis')
            ->where('seo.breadcrumbs.2.url', 'https://osis.smpbq.sch.id/berita/rapat-kerja-evaluasi-osis'),
        );

    $html = (string) $response->getContent();
    $scripts = parseSemanticJsonLdScripts($html);

    expect($scripts)->toHaveCount(1)
        ->and($scripts[0]['type'])->toBe('application/ld+json')
        ->and($scripts[0]['inertia'])->toBe('breadcrumb-jsonld');

    $rawJson = $scripts[0]['content'];
    expect($rawJson)
        ->toContain('\\u0026')
        ->not->toContain('<strong>')
        ->not->toContain("<script>alert('xss')</script>");

    $decoded = json_decode($rawJson, true, flags: JSON_THROW_ON_ERROR);

    expect($decoded)->toMatchArray([
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
    ])->and($decoded['itemListElement'])->toBe([
        [
            '@type' => 'ListItem',
            'position' => 1,
            'name' => 'Beranda',
            'item' => 'https://osis.smpbq.sch.id/',
        ],
        [
            '@type' => 'ListItem',
            'position' => 2,
            'name' => 'Berita',
            'item' => 'https://osis.smpbq.sch.id/berita',
        ],
        [
            '@type' => 'ListItem',
            'position' => 3,
            'name' => 'Rapat "Kerja" & Evaluasi OSIS',
            'item' => 'https://osis.smpbq.sch.id/berita/rapat-kerja-evaluasi-osis',
        ],
    ]);
});

test('breadcrumb structured data is absent from non-detail and private pages', function () {
    NewsArticle::factory()->create([
        'title' => 'Berita Publik',
        'slug' => 'berita-publik',
    ]);

    foreach (['/', '/divisi', '/anggota', '/berita', '/galeri'] as $path) {
        $html = (string) $this->get($path)->assertOk()->getContent();

        expect(parseSemanticJsonLdScripts($html))->toBe([]);
    }

    $loginHtml = (string) $this->get(route('login'))->assertOk()->getContent();
    $errorHtml = (string) $this->get('/halaman-semantik-tidak-ada')->assertNotFound()->getContent();

    expect(parseSemanticJsonLdScripts($loginHtml))->toBe([])
        ->and(parseSemanticJsonLdScripts($errorHtml))->toBe([]);
});

test('breadcrumb json-ld never contains student or member information', function () {
    $article = NewsArticle::factory()->create([
        'title' => 'Berita Aman Privasi',
        'slug' => 'berita-aman-privasi',
    ]);

    $html = (string) $this->get(route('news.show', $article, absolute: false))
        ->assertOk()
        ->getContent();
    $scripts = parseSemanticJsonLdScripts($html);

    expect($scripts)->toHaveCount(1);

    $rawJson = $scripts[0]['content'];
    $decoded = json_decode($rawJson, true, flags: JSON_THROW_ON_ERROR);

    expect($rawJson)
        ->not->toContain('/anggota')
        ->not->toContain('/divisi')
        ->not->toContain('/admin')
        ->not->toContain('/login')
        ->not->toContain('/settings')
        ->and($decoded['itemListElement'])->toHaveCount(3);
});
