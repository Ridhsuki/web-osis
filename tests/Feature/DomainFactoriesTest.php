<?php

use App\Enums\Gender;
use App\Enums\HomepagePosition;
use App\Enums\MediaDirectory;
use App\Enums\TransactionType;
use App\Models\Division;
use App\Models\FinanceTransaction;
use App\Models\GalleryItem;
use App\Models\HomepageMedia;
use App\Models\HomepageSlot;
use App\Models\Member;
use App\Models\NewsArticle;
use App\Models\Pillar;
use Carbon\CarbonImmutable;

it('creates valid division records with unique normalized keys', function () {
    $divisions = Division::factory()->count(3)->create();

    expect($divisions)->toHaveCount(3);

    foreach ($divisions as $division) {
        $this->assertModelExists($division);

        expect($division->name)->toStartWith('Divisi ')
            ->and($division->name_key)->toBe(Division::normalizeNameKey($division->name))
            ->and($division->sort_order)->toBeGreaterThanOrEqual(1);
    }

    expect($divisions->pluck('name_key')->unique())->toHaveCount(3);
});

it('creates valid member records with related divisions and gender or photo states', function () {
    $member = Member::factory()->create();
    $maleWithPhoto = Member::factory()->male()->withPhoto()->create();
    $femaleWithoutPhoto = Member::factory()->female()->withoutPhoto()->create();

    $this->assertModelExists($member);
    $this->assertModelExists($maleWithPhoto);
    $this->assertModelExists($femaleWithoutPhoto);

    expect($member->division)->toBeInstanceOf(Division::class)
        ->and($member->gender)->toBeInstanceOf(Gender::class)
        ->and($member->vision_mission)->toContain('Visi:')
        ->and($member->photo_path)->toBeNull();

    expect($maleWithPhoto->gender)->toBe(Gender::Male)
        ->and(MediaDirectory::normalizeManagedPath($maleWithPhoto->photo_path))->not->toBeNull()
        ->and($maleWithPhoto->photo_path)->toStartWith('osis/members/');

    expect($femaleWithoutPhoto->gender)->toBe(Gender::Female)
        ->and($femaleWithoutPhoto->photo_path)->toBeNull();
});

it('creates valid news article records with unique slugs and image states', function () {
    $articles = NewsArticle::factory()->count(3)->create();
    $withImage = NewsArticle::factory()->withImage()->create();
    $withoutImage = NewsArticle::factory()->withoutImage()->create();

    foreach ($articles as $article) {
        $this->assertModelExists($article);

        expect($article->slug)->not->toBeEmpty()
            ->and($article->content)->not->toBeEmpty()
            ->and($article->published_date)->toBeInstanceOf(CarbonImmutable::class);
    }

    expect($articles->pluck('slug')->unique())->toHaveCount(3)
        ->and(MediaDirectory::normalizeManagedPath($withImage->image_path))->not->toBeNull()
        ->and($withImage->image_path)->toStartWith('osis/news/')
        ->and($withoutImage->image_path)->toBeNull();
});

it('creates valid gallery item records with managed local image paths', function () {
    $item = GalleryItem::factory()->create();

    $this->assertModelExists($item);

    expect($item->title)->not->toBeEmpty()
        ->and($item->description)->not->toBeEmpty()
        ->and(MediaDirectory::normalizeManagedPath($item->image_path))->not->toBeNull()
        ->and($item->image_path)->toStartWith('osis/gallery/');
});

it('creates valid pillar records with optional avatar states', function () {
    $pillar = Pillar::factory()->create();
    $withAvatar = Pillar::factory()->withAvatar()->create();
    $withoutAvatar = Pillar::factory()->withoutAvatar()->create();

    $this->assertModelExists($pillar);
    $this->assertModelExists($withAvatar);
    $this->assertModelExists($withoutAvatar);

    expect($pillar->title)->not->toBeEmpty()
        ->and($pillar->description)->not->toBeEmpty()
        ->and($pillar->sort_order)->toBeGreaterThanOrEqual(1)
        ->and(MediaDirectory::normalizeManagedPath($withAvatar->avatar_path))->not->toBeNull()
        ->and($withAvatar->avatar_path)->toStartWith('osis/pillars/')
        ->and($withoutAvatar->avatar_path)->toBeNull();
});

it('creates valid homepage media and slot records across hero, banner, and empty states', function () {
    $heroMedia = HomepageMedia::factory()->hero()->create();
    $bannerMedia = HomepageMedia::factory()->banner()->create();
    $heroSlot = HomepageSlot::factory()->hero()->for($heroMedia, 'homepageMedia')->create();
    $bannerSlot = HomepageSlot::factory()->banner()->empty()->create();

    $this->assertModelExists($heroMedia);
    $this->assertModelExists($bannerMedia);
    $this->assertModelExists($heroSlot);
    $this->assertModelExists($bannerSlot);

    expect($heroMedia->position)->toBe(HomepagePosition::Hero)
        ->and($bannerMedia->position)->toBe(HomepagePosition::Banner)
        ->and(MediaDirectory::normalizeManagedPath($heroMedia->image_path))->not->toBeNull()
        ->and($heroMedia->image_path)->toStartWith('osis/homepage/');

    expect($heroSlot->slot)->toBe(HomepagePosition::Hero)
        ->and($heroSlot->homepageMedia?->is($heroMedia))->toBeTrue()
        ->and($bannerSlot->slot)->toBe(HomepagePosition::Banner)
        ->and($bannerSlot->homepage_media_id)->toBeNull();
});

it('creates valid finance transaction records with matching categories for income and expense', function () {
    $income = FinanceTransaction::factory()->income()->create();
    $expense = FinanceTransaction::factory()->expense()->create();

    $this->assertModelExists($income);
    $this->assertModelExists($expense);

    expect($income->transaction_type)->toBe(TransactionType::Income)
        ->and($income->category)->toBeIn([
            'Dana Bantuan Sekolah',
            'Infaq & Kas Siswa',
            'Sponsorship & Donatur',
            'Sisa Anggaran Kegiatan',
            'Pemasukan Lainnya',
        ])
        ->and($income->transaction_date)->toBeInstanceOf(CarbonImmutable::class)
        ->and($income->amount)->toBeGreaterThan(0);

    expect($expense->transaction_type)->toBe(TransactionType::Expense)
        ->and($expense->category)->toBeIn([
            'Program Kerja & Kegiatan',
            'Perlengkapan & Kesekretariatan',
            'Konsumsi Rapat & Acara',
            'Bakti Sosial',
            'Publikasi & Dokumentasi',
            'Pengeluaran Lainnya',
        ])
        ->and($expense->transaction_date)->toBeInstanceOf(CarbonImmutable::class)
        ->and($expense->amount)->toBeGreaterThan(0);
});
