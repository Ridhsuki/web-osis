<?php

namespace App\Http\Controllers;

use App\Actions\Seo\BuildSeoMetadata;
use App\Models\GalleryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    public const int PER_PAGE = 12;

    private const string FALLBACK_ALT = 'Foto dokumentasi kegiatan OSIS';

    public function __construct(private readonly BuildSeoMetadata $buildSeoMetadata) {}

    /**
     * Render the paginated public Galeri page ordered newest first.
     */
    public function __invoke(): Response|RedirectResponse
    {
        $items = GalleryItem::query()
            ->select([
                'id',
                'title',
                'image_path',
                'description',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        if ($items->currentPage() > $items->lastPage()) {
            return redirect()->route(
                'gallery.index',
                $items->lastPage() > 1 ? ['page' => $items->lastPage()] : [],
            );
        }

        $links = $items->linkCollection()->values();
        $lastLinkIndex = $links->count() - 1;

        return Inertia::render('gallery/index', [
            'seo' => $this->buildSeoMetadata->forGallery(
                $items->currentPage(),
                $items->lastPage(),
                $items->getCollection()->first()?->image_url,
            ),
            'items' => $items
                ->getCollection()
                ->map(fn (GalleryItem $item): array => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'description' => $item->description,
                    'image_url' => $item->image_url,
                    'alt' => $this->resolveAltText($item),
                ])
                ->all(),
            'pagination' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
                'from' => $items->firstItem(),
                'to' => $items->lastItem(),
                'links' => $links
                    ->map(fn (array $link, int $index): array => [
                        'label' => match ($index) {
                            0 => 'Sebelumnya',
                            $lastLinkIndex => 'Berikutnya',
                            default => (string) $link['label'],
                        },
                        'url' => $link['url'],
                        'active' => (bool) $link['active'],
                    ])
                    ->all(),
            ],
        ]);
    }

    /**
     * Resolve meaningful image alt text from the item title with a safe fallback.
     */
    private function resolveAltText(GalleryItem $item): string
    {
        $title = Str::squish($item->title);

        return $title !== '' ? $title : self::FALLBACK_ALT;
    }
}
