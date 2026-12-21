<?php

use App\Actions\Media\ResolveImageUrl;
use App\Enums\TransactionType;

return [

    /*
    |--------------------------------------------------------------------------
    | Public SEO Metadata Defaults
    |--------------------------------------------------------------------------
    |
    | Default fallback image path (relative to `public/` or absolute URL) used
    | when a public page or news article has no dedicated social share visual.
    |
    */

    'seo' => [
        'default_image' => env('SEO_DEFAULT_IMAGE', ResolveImageUrl::PLACEHOLDER_PATH),
    ],

    /*
    |--------------------------------------------------------------------------
    | Dana OSIS Finance Categories
    |--------------------------------------------------------------------------
    |
    | These are the approved finance categories from the original administration
    | prototype. Keys are the `TransactionType` backing values, so category names
    | are always validated against the selected transaction type. Category names
    | stay in Indonesian because they are user-facing editorial data.
    |
    */

    'finance' => [
        'categories' => [
            TransactionType::Income->value => [
                'Dana Bantuan Sekolah',
                'Infaq & Kas Siswa',
                'Sponsorship & Donatur',
                'Sisa Anggaran Kegiatan',
                'Pemasukan Lainnya',
            ],
            TransactionType::Expense->value => [
                'Program Kerja & Kegiatan',
                'Perlengkapan & Kesekretariatan',
                'Konsumsi Rapat & Acara',
                'Bakti Sosial',
                'Publikasi & Dokumentasi',
                'Pengeluaran Lainnya',
            ],
        ],
    ],

];
