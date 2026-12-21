<?php

namespace App\Http\Controllers;

use App\Actions\Seo\BuildSitemap;
use Illuminate\Http\Response;
use XMLWriter;

class SitemapController extends Controller
{
    public function __construct(private readonly BuildSitemap $buildSitemap) {}

    /**
     * Render the database-driven XML sitemap for publicly indexable canonical URLs.
     */
    public function __invoke(): Response
    {
        $xml = $this->renderXml($this->buildSitemap->entries());

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    /**
     * Serialize sitemap entries with XMLWriter so all URL values are escaped safely.
     *
     * @param  list<array{loc: string, lastmod: string|null}>  $entries
     */
    private function renderXml(array $entries): string
    {
        $writer = new XMLWriter;
        $writer->openMemory();
        $writer->startDocument('1.0', 'UTF-8');
        $writer->startElement('urlset');
        $writer->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        foreach ($entries as $entry) {
            $writer->startElement('url');
            $writer->writeElement('loc', $entry['loc']);

            if ($entry['lastmod'] !== null && $entry['lastmod'] !== '') {
                $writer->writeElement('lastmod', $entry['lastmod']);
            }

            $writer->endElement();
        }

        $writer->endElement();
        $writer->endDocument();

        return $writer->outputMemory();
    }
}
