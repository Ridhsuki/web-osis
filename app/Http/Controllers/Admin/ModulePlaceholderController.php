<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ModulePlaceholderController extends Controller
{
    /**
     * Module metadata keyed by the registered admin route name.
     *
     * @var array<string, array{key: string, title: string, description: string, issueNumber: int}>
     */
    private const array MODULES = [
        'admin.homepage-media.index' => [
            'key' => 'homepage-media',
            'title' => 'Beranda Media',
            'description' => 'Pustaka foto beranda dan pengaturan slot hero serta banner utama dijadwalkan pada tahap implementasi berikutnya.',
            'issueNumber' => 38,
        ],
        'admin.divisions.index' => [
            'key' => 'divisions',
            'title' => 'Divisi',
            'description' => 'Pengelolaan daftar divisi organisasi dan urutan tampilnya dijadwalkan pada tahap implementasi berikutnya.',
            'issueNumber' => 33,
        ],
        'admin.members.index' => [
            'key' => 'members',
            'title' => 'Anggota',
            'description' => 'Pengelolaan direktori pengurus OSIS beserta unggah foto dan penempatan divisi dijadwalkan pada tahap implementasi berikutnya.',
            'issueNumber' => 34,
        ],
        'admin.news.index' => [
            'key' => 'news',
            'title' => 'Berita',
            'description' => 'Publikasi artikel berita kegiatan, tanggal terbit, gambar sampul, dan slug dijadwalkan pada tahap implementasi berikutnya.',
            'issueNumber' => 35,
        ],
        'admin.gallery.index' => [
            'key' => 'gallery',
            'title' => 'Galeri',
            'description' => 'Pengelolaan dokumentasi foto kegiatan galeri organisasi dijadwalkan pada tahap implementasi berikutnya.',
            'issueNumber' => 36,
        ],
    ];

    /**
     * Render the reusable landing placeholder for an upcoming admin CRUD module.
     */
    public function __invoke(Request $request): Response
    {
        $routeName = $request->route()?->getName();
        $module = is_string($routeName) ? (self::MODULES[$routeName] ?? null) : null;

        if ($module === null) {
            abort(404);
        }

        return Inertia::render('admin/module-placeholder', [
            'module' => $module,
        ]);
    }
}
