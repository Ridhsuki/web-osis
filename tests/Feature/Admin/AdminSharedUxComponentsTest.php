<?php

use App\Enums\HomepagePosition;
use App\Enums\TransactionType;
use App\Models\Division;
use App\Models\FinanceTransaction;
use App\Models\GalleryItem;
use App\Models\HomepageMedia;
use App\Models\HomepageSlot;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('all seven admin modules adopt shared ux components without duplicated boilerplate', function () {
    $modules = [
        'divisions' => [
            'path' => resource_path('js/pages/admin/divisions/index.tsx'),
            'required' => ['ConfirmDialog', 'DataTable', 'EmptyState', 'FormErrorSummary', 'MobileCardList', 'ProcessingButton', 'getFieldErrorProps', 'createAdminRequestErrorHandlers', 'useDialogReturnFocus', 'onCloseAutoFocus'],
        ],
        'members' => [
            'path' => resource_path('js/pages/admin/members/index.tsx'),
            'required' => ['ConfirmDialog', 'DataTable', 'EmptyState', 'FormErrorSummary', 'ImageUploadField', 'MobileCardList', 'Pagination', 'ProcessingButton', 'getFieldErrorProps', 'createAdminRequestErrorHandlers', 'useDialogReturnFocus', 'onCloseAutoFocus'],
        ],
        'news' => [
            'path' => resource_path('js/pages/admin/news/index.tsx'),
            'required' => ['ConfirmDialog', 'DataTable', 'EmptyState', 'FormErrorSummary', 'ImageUploadField', 'MobileCardList', 'Pagination', 'ProcessingButton', 'getFieldErrorProps', 'createAdminRequestErrorHandlers', 'useDialogReturnFocus', 'onCloseAutoFocus'],
        ],
        'gallery' => [
            'path' => resource_path('js/pages/admin/gallery/index.tsx'),
            'required' => ['ConfirmDialog', 'EmptyState', 'FormErrorSummary', 'ImageUploadField', 'MobileCardList', 'Pagination', 'ProcessingButton', 'getFieldErrorProps', 'createAdminRequestErrorHandlers', 'useDialogReturnFocus', 'onCloseAutoFocus'],
        ],
        'pillars' => [
            'path' => resource_path('js/pages/admin/pillars/index.tsx'),
            'required' => ['ConfirmDialog', 'EmptyState', 'FormErrorSummary', 'ImageUploadField', 'MobileCardList', 'ProcessingButton', 'getFieldErrorProps', 'createAdminRequestErrorHandlers', 'useDialogReturnFocus', 'onCloseAutoFocus'],
        ],
        'homepage-media' => [
            'path' => resource_path('js/pages/admin/homepage-media/index.tsx'),
            'required' => ['ConfirmDialog', 'EmptyState', 'FormErrorSummary', 'ImageUploadField', 'MobileCardList', 'Pagination', 'ProcessingButton', 'getFieldErrorProps', 'createAdminRequestErrorHandlers', 'useDialogReturnFocus', 'onCloseAutoFocus'],
        ],
        'finance' => [
            'path' => resource_path('js/pages/admin/finance/index.tsx'),
            'required' => ['ConfirmDialog', 'DataTable', 'EmptyState', 'FormErrorSummary', 'MobileCardList', 'Pagination', 'ProcessingButton', 'getFieldErrorProps', 'createAdminRequestErrorHandlers', 'useDialogReturnFocus', 'onCloseAutoFocus'],
        ],
    ];

    foreach ($modules as $name => $config) {
        $source = file_get_contents($config['path']);

        expect($source)->not->toBeFalse();

        foreach ($config['required'] as $symbol) {
            expect($source)->toContain($symbol);
        }

        expect($source)
            ->not->toContain('URL.createObjectURL')
            ->not->toContain('URL.revokeObjectURL')
            ->not->toContain('<table');
    }
});

test('shared confirm dialog and input error components expose expected accessibility primitives', function () {
    $confirmDialogSource = file_get_contents(resource_path('js/components/admin/confirm-dialog.tsx'));
    $inputErrorSource = file_get_contents(resource_path('js/components/input-error.tsx'));
    $formErrorSummarySource = file_get_contents(resource_path('js/components/admin/form-error-summary.tsx'));
    $paginationSource = file_get_contents(resource_path('js/components/admin/pagination.tsx'));

    expect($confirmDialogSource)
        ->toContain("from '@/components/ui/dialog'")
        ->toContain('onEscapeKeyDown')
        ->toContain('onPointerDownOutside')
        ->toContain('showCloseButton={!isLocked}')
        ->toContain('ProcessingButton')
        ->and($inputErrorSource)
        ->toContain('aria-invalid')
        ->toContain('aria-describedby')
        ->toContain('aria-live="polite"')
        ->and($formErrorSummarySource)
        ->toContain('role="alert"')
        ->toContain('tabIndex={-1}')
        ->and($paginationSource)
        ->toContain('aria-current="page"')
        ->toContain('aria-disabled')
        ->not->toContain('href="#"');
});

test('representative data-table and mobile-card modules render expected inertia props', function () {
    $user = User::factory()->create();
    $division = Division::factory()->create(['name' => 'Divisi Humas', 'sort_order' => 1]);
    Member::factory()->count(16)->create(['division_id' => $division->id]);

    $this->actingAs($user)
        ->get(route('admin.divisions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/divisions/index')
            ->has('divisions', 1)
            ->where('divisions.0.members_count', 16),
        );

    $this->actingAs($user)
        ->get(route('admin.members.index', ['division_id' => $division->id, 'page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/members/index')
            ->has('members', 1)
            ->where('filters.division_id', $division->id)
            ->where('pagination.current_page', 2)
            ->where('pagination.total', 16),
        );
});

test('representative image upload and homepage media source selection pages preserve contracts', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $galleryPath = UploadedFile::fake()->image('kegiatan.jpg', 1200, 800)->store('osis/gallery', 'public');
    $galleryItem = GalleryItem::factory()->create([
        'title' => 'Dokumentasi MPLS',
        'image_path' => $galleryPath,
    ]);

    $homepagePath = UploadedFile::fake()->image('hero.jpg', 1200, 800)->store('osis/homepage', 'public');
    $media = HomepageMedia::factory()->create([
        'title' => 'Hero Utama',
        'position' => HomepagePosition::Hero,
        'image_path' => $homepagePath,
    ]);
    HomepageSlot::query()->updateOrCreate(
        ['slot' => HomepagePosition::Hero],
        ['homepage_media_id' => $media->id],
    );

    $this->actingAs($user)
        ->get(route('admin.gallery.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/gallery/index')
            ->has('items', 1)
            ->where('items.0.id', $galleryItem->id),
        );

    $this->actingAs($user)
        ->get(route('admin.homepage-media.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/homepage-media/index')
            ->where('slots.hero.media_id', $media->id)
            ->has('galleryItems', 1)
            ->where('galleryItems.0.id', $galleryItem->id)
            ->where('galleryItems.0.title', 'Dokumentasi MPLS'),
        );
});

test('dana osis preserves exact string precision and filtered summary after ux migration', function () {
    $user = User::factory()->create();

    FinanceTransaction::factory()->create([
        'transaction_type' => TransactionType::Income,
        'category' => 'Iuran Anggota',
        'description' => 'Iuran Kas Bulanan',
        'amount' => 1250000,
    ]);
    FinanceTransaction::factory()->create([
        'transaction_type' => TransactionType::Expense,
        'category' => 'Kegiatan OSIS',
        'description' => 'Dekorasi Panggung',
        'amount' => 2000000,
    ]);

    $this->actingAs($user)
        ->get(route('admin.finance.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/finance/index')
            ->where('summary.income', '1250000')
            ->where('summary.expense', '2000000')
            ->where('summary.balance', '-750000')
            ->where('summary.is_negative', true)
            ->has('transactions', 2),
        );

    $this->actingAs($user)
        ->get(route('admin.finance.index', ['transaction_type' => 'income']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/finance/index')
            ->where('summary.income', '1250000')
            ->where('summary.expense', '0')
            ->where('summary.balance', '1250000')
            ->where('summary.is_negative', false)
            ->has('transactions', 1),
        );
});
