<?php

namespace App\Http\Controllers;

use App\Actions\Seo\BuildSeoMetadata;
use Illuminate\Http\Response;

class RobotsController extends Controller
{
    public function __construct(private readonly BuildSeoMetadata $buildSeoMetadata) {}

    /**
     * Render robots.txt using the configured canonical origin for the sitemap reference.
     *
     * Routes that rely on crawler-observed noindex directives are deliberately not disallowed.
     */
    public function __invoke(): Response
    {
        $content = implode("\n", [
            'User-agent: *',
            'Allow: /',
            '',
            'Sitemap: '.$this->buildSeoMetadata->canonicalUrl('/sitemap.xml'),
            '',
        ]);

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
