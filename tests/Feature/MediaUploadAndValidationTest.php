<?php

use App\Actions\Media\DeleteImage;
use App\Actions\Media\OptimizeImage;
use App\Actions\Media\ResolveImageUrl;
use App\Actions\Media\StoreImage;
use App\Enums\Gender;
use App\Enums\HomepagePosition;
use App\Enums\MediaDirectory;
use App\Models\Division;
use App\Models\GalleryItem;
use App\Models\HomepageMedia;
use App\Models\HomepageSlot;
use App\Models\Member;
use App\Models\NewsArticle;
use App\Models\Pillar;
use App\Rules\ImageUploadRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

it('stores accepted image formats under predictable uuid paths on the public disk', function (string $filename, string $expectedExtension, MediaDirectory $directory) {
    Storage::fake('public');

    $file = UploadedFile::fake()->image($filename, 320, 240);
    $storedPath = app(StoreImage::class)->handle($file, $directory);

    $expectedPrefix = 'osis/'.$directory->value.'/';

    expect($storedPath)->toStartWith($expectedPrefix)
        ->and($storedPath)->toMatch('/^osis\/'.preg_quote($directory->value, '/').'\/[0-9a-f-]{36}\.'.$expectedExtension.'$/')
        ->and(Storage::disk('public')->exists($storedPath))->toBeTrue();
})->with([
    'jpg member photo' => ['avatar.jpg', 'jpg', MediaDirectory::Members],
    'jpeg news cover' => ['cover.jpeg', 'jpg', MediaDirectory::News],
    'png gallery photo' => ['photo.png', 'png', MediaDirectory::Gallery],
    'webp pillar avatar' => ['pillar.webp', 'webp', MediaDirectory::Pillars],
    'webp homepage hero' => ['hero.webp', 'webp', MediaDirectory::Homepage],
]);

it('validates uploaded images through a FormRequest and accepts jpg, jpeg, png, and webp up to 5 MB', function (string $filename, int $kilobytes) {
    Storage::fake('public');

    Route::post('/_test/image-upload', function (TestRequiredImageUploadRequest $request): JsonResponse {
        $path = app(StoreImage::class)->handle($request->file('image'), MediaDirectory::Gallery);

        return response()->json(['path' => $path], 201);
    });

    $file = UploadedFile::fake()->image($filename, 640, 480)->size($kilobytes);

    $response = $this->postJson('/_test/image-upload', [
        'image' => $file,
    ]);

    $response->assertCreated();
    $storedPath = $response->json('path');

    expect($storedPath)->toStartWith('osis/gallery/')
        ->and(Storage::disk('public')->exists($storedPath))->toBeTrue();
})->with([
    'valid jpg' => ['photo.jpg', 100],
    'valid jpeg' => ['photo.jpeg', 100],
    'valid png' => ['photo.png', 100],
    'valid webp' => ['photo.webp', 100],
    'exact 5 MB limit' => ['boundary.jpg', 5120],
]);

it('rejects unsupported formats, svg files, spoofed extensions, oversized files, and external urls with field-level errors', function (mixed $input) {
    Storage::fake('public');

    Route::post('/_test/image-upload-reject', function (TestRequiredImageUploadRequest $request): JsonResponse {
        return response()->json(['ok' => true]);
    });

    $response = $this->postJson('/_test/image-upload-reject', [
        'image' => $input,
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['image']);

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
})->with([
    'svg image' => fn (): UploadedFile => UploadedFile::fake()->createWithContent(
        'vector.svg',
        '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
    ),
    'spoofed svg with jpg extension' => fn (): UploadedFile => UploadedFile::fake()->createWithContent(
        'spoofed.jpg',
        '<svg xmlns="http://www.w3.org/2000/svg"><rect width="10" height="10"/></svg>',
    ),
    'spoofed plain text with png extension' => fn (): UploadedFile => UploadedFile::fake()->createWithContent(
        'fake.png',
        'not a real png image',
    ),
    'php script disguised as jpg' => fn (): UploadedFile => UploadedFile::fake()->createWithContent(
        'shell.php.jpg',
        '<?php echo "executed"; ?>',
    ),
    'gif animation' => fn (): UploadedFile => UploadedFile::fake()->image('animated.gif', 100, 100),
    'pdf document' => fn (): UploadedFile => UploadedFile::fake()->create('document.pdf', 50, 'application/pdf'),
    'oversized 5121 KB image' => fn (): UploadedFile => UploadedFile::fake()->image('too-big.jpg', 100, 100)->size(5121),
    'dimensions exceeding 8192 px' => fn (): UploadedFile => UploadedFile::fake()->image('too-wide.png', 9000, 10),
    'external https url' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d',
    'data uri payload' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJ',
    'missing required image' => null,
]);

it('supports optional image uploads when null and enforces custom dimension constraints when provided', function () {
    $optionalValidator = Validator::make(['photo' => null], [
        'photo' => ImageUploadRules::optional(),
    ]);

    expect($optionalValidator->passes())->toBeTrue();

    $tooSmallValidator = Validator::make([
        'photo' => UploadedFile::fake()->image('tiny.jpg', 50, 50),
    ], [
        'photo' => ImageUploadRules::optional(Rule::dimensions()->minWidth(200)->minHeight(200)),
    ]);

    expect($tooSmallValidator->fails())->toBeTrue()
        ->and($tooSmallValidator->errors()->has('photo'))->toBeTrue();
});

it('resizes oversized uploads and compresses large images while preserving format and aspect ratio', function () {
    Storage::fake('public');

    $large = imagecreatetruecolor(2400, 1200);
    ob_start();
    imagejpeg($large, null, 100);
    $largeBytes = (string) ob_get_clean();
    imagedestroy($large);

    $largePath = app(StoreImage::class)->handle(
        UploadedFile::fake()->createWithContent('large.jpg', $largeBytes),
        MediaDirectory::Homepage,
    );

    $storedLargePath = Storage::disk('public')->path($largePath);
    $largeInfo = getimagesize($storedLargePath);

    expect($largeInfo)->not->toBeFalse()
        ->and($largeInfo[0])->toBe(1920)
        ->and($largeInfo[1])->toBe(960)
        ->and($largeInfo['mime'])->toBe('image/jpeg')
        ->and(Storage::disk('public')->get($largePath))->not->toBe($largeBytes);

    mt_srand(52);
    $noisy = imagecreatetruecolor(640, 480);

    for ($y = 0; $y < 480; $y += 2) {
        for ($x = 0; $x < 640; $x += 2) {
            $color = imagecolorallocate(
                $noisy,
                mt_rand(0, 255),
                mt_rand(0, 255),
                mt_rand(0, 255),
            );
            imagefilledrectangle($noisy, $x, $y, $x + 1, $y + 1, $color);
        }
    }

    ob_start();
    imagejpeg($noisy, null, 100);
    $noisyBytes = (string) ob_get_clean();
    imagedestroy($noisy);

    $noisyPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->createWithContent('noisy.jpg', $noisyBytes),
        MediaDirectory::News,
    );

    $storedNoisyBytes = Storage::disk('public')->get($noisyPath);

    expect($storedNoisyBytes)->toBeString()
        ->and(strlen((string) $storedNoisyBytes))->toBeLessThan(strlen($noisyBytes))
        ->and(getimagesize(Storage::disk('public')->path($noisyPath))[0])->toBe(640);
});

it('preserves small image dimensions and png transparency during storage', function () {
    Storage::fake('public');

    $png = imagecreatetruecolor(64, 64);
    imagealphablending($png, false);
    imagesavealpha($png, true);
    $transparent = imagecolorallocatealpha($png, 0, 0, 0, 127);
    imagefill($png, 0, 0, $transparent);
    $red = imagecolorallocatealpha($png, 255, 0, 0, 0);
    imagefilledrectangle($png, 16, 16, 47, 47, $red);

    ob_start();
    imagepng($png, null, 0);
    $pngBytes = (string) ob_get_clean();
    imagedestroy($png);

    $storedPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->createWithContent('transparent.png', $pngBytes),
        MediaDirectory::Gallery,
    );
    $absolutePath = Storage::disk('public')->path($storedPath);
    $storedInfo = getimagesize($absolutePath);

    expect($storedInfo)->not->toBeFalse()
        ->and($storedInfo[0])->toBe(64)
        ->and($storedInfo[1])->toBe(64)
        ->and($storedInfo['mime'])->toBe('image/png');

    $storedImage = imagecreatefrompng($absolutePath);
    $corner = imagecolorsforindex($storedImage, imagecolorat($storedImage, 0, 0));
    $center = imagecolorsforindex($storedImage, imagecolorat($storedImage, 32, 32));
    imagedestroy($storedImage);

    expect($corner['alpha'])->toBe(127)
        ->and($center['alpha'])->toBe(0)
        ->and($center['red'])->toBe(255);
});

it('stores the original upload when image optimization is unavailable', function () {
    Storage::fake('public');

    $this->mock(OptimizeImage::class)
        ->shouldReceive('handle')
        ->once()
        ->andReturnNull();

    $file = UploadedFile::fake()->image('fallback.jpg', 320, 240);
    $originalBytes = (string) file_get_contents($file->getRealPath());
    $storedPath = app(StoreImage::class)->handle(
        $file,
        MediaDirectory::Gallery,
    );
    $absolutePath = Storage::disk('public')->path($storedPath);
    $storedInfo = getimagesize($absolutePath);

    expect(Storage::disk('public')->get($storedPath))->toBe($originalBytes)
        ->and($storedInfo)->not->toBeFalse()
        ->and($storedInfo[0])->toBe(320)
        ->and($storedInfo[1])->toBe(240)
        ->and($storedInfo['mime'])->toBe('image/jpeg');
});

it('resizes webp uploads while preserving their format', function () {
    if (! function_exists('imagewebp') || ! function_exists('imagecreatefromwebp')) {
        $this->markTestSkipped('GD WebP support is unavailable in this environment.');
    }

    Storage::fake('public');

    $webp = imagecreatetruecolor(2400, 1200);
    ob_start();
    imagewebp($webp, null, 90);
    $webpBytes = (string) ob_get_clean();
    imagedestroy($webp);

    $storedPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->createWithContent('large.webp', $webpBytes),
        MediaDirectory::Gallery,
    );
    $storedInfo = getimagesize(Storage::disk('public')->path($storedPath));

    expect($storedInfo)->not->toBeFalse()
        ->and($storedInfo[0])->toBe(1920)
        ->and($storedInfo[1])->toBe(960)
        ->and($storedInfo['mime'])->toBe('image/webp');
});

it('rejects invalid or oversized uploads directly in StoreImage', function () {
    Storage::fake('public');

    $storeImage = app(StoreImage::class);

    $oversized = UploadedFile::fake()->image('huge.jpg', 100, 100)->size(5121);
    $spoofedSvg = UploadedFile::fake()->createWithContent('evil.jpg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
    $phpPayload = UploadedFile::fake()->createWithContent('shell.php.jpg', '<?php echo "executed"; ?>');
    $gif = UploadedFile::fake()->image('anim.gif', 10, 10);

    expect(fn () => $storeImage->handle($oversized, MediaDirectory::Members))
        ->toThrow(InvalidArgumentException::class)
        ->and(fn () => $storeImage->handle($spoofedSvg, MediaDirectory::Members))
        ->toThrow(InvalidArgumentException::class)
        ->and(fn () => $storeImage->handle($phpPayload, MediaDirectory::Members))
        ->toThrow(InvalidArgumentException::class)
        ->and(fn () => $storeImage->handle($gif, MediaDirectory::Members))
        ->toThrow(InvalidArgumentException::class);

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

it('resolves public disk urls for stored images and falls back to the local placeholder when missing or unsafe', function () {
    Storage::fake('public');

    $resolver = app(ResolveImageUrl::class);
    $placeholderUrl = $resolver->placeholderUrl();

    expect($placeholderUrl)->toEndWith('/images/image-placeholder.svg')
        ->and(file_exists(public_path(ResolveImageUrl::PLACEHOLDER_PATH)))->toBeTrue();

    $storedPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('member.jpg', 200, 200),
        MediaDirectory::Members,
    );

    $division = Division::query()->create(['name' => 'BPH', 'sort_order' => 1]);
    $member = Member::query()->create([
        'division_id' => $division->id,
        'name' => 'Rayyan',
        'gender' => Gender::Male,
        'photo_path' => $storedPath,
        'vision_mission' => 'Visi misi',
    ]);

    expect($member->photo_url)->toBe(Storage::disk('public')->url($storedPath));

    Storage::disk('public')->delete($storedPath);

    expect($member->photo_url)->toBe($placeholderUrl)
        ->and($resolver->handle(null))->toBe($placeholderUrl)
        ->and($resolver->handle('https://example.com/external.jpg'))->toBe($placeholderUrl)
        ->and($resolver->handle('../secret.txt'))->toBe($placeholderUrl);
});

it('persists image paths, replaces old files after update, and deletes files on record deletion across all image-bearing models', function () {
    Storage::fake('public');

    $storeImage = app(StoreImage::class);
    $division = Division::query()->create(['name' => 'Keagamaan', 'sort_order' => 1]);

    // Member (photo_path)
    $memberOld = $storeImage->handle(UploadedFile::fake()->image('m1.jpg'), MediaDirectory::Members);
    $memberNew = $storeImage->handle(UploadedFile::fake()->image('m2.png'), MediaDirectory::Members);
    $member = Member::query()->create([
        'division_id' => $division->id,
        'name' => 'Zaidan',
        'gender' => Gender::Male,
        'photo_path' => $memberOld,
        'vision_mission' => 'Visi',
    ]);
    $member->update(['photo_path' => $memberNew]);
    expect(Storage::disk('public')->exists($memberOld))->toBeFalse()
        ->and(Storage::disk('public')->exists($memberNew))->toBeTrue()
        ->and($member->photo_url)->toBe(Storage::disk('public')->url($memberNew));
    $member->update(['photo_path' => null]);
    expect(Storage::disk('public')->exists($memberNew))->toBeFalse()
        ->and($member->photo_url)->toBe(app(ResolveImageUrl::class)->placeholderUrl());
    $member->delete();

    // NewsArticle (image_path)
    $newsOld = $storeImage->handle(UploadedFile::fake()->image('n1.jpg'), MediaDirectory::News);
    $newsNew = $storeImage->handle(UploadedFile::fake()->image('n2.webp'), MediaDirectory::News);
    $article = NewsArticle::query()->create([
        'title' => 'Berita Satu',
        'slug' => 'berita-satu',
        'content' => 'Konten',
        'image_path' => $newsOld,
        'published_date' => '2026-02-10',
    ]);
    $article->update(['image_path' => $newsNew]);
    expect(Storage::disk('public')->exists($newsOld))->toBeFalse()
        ->and(Storage::disk('public')->exists($newsNew))->toBeTrue()
        ->and($article->image_url)->toBe(Storage::disk('public')->url($newsNew));
    $article->delete();
    expect(Storage::disk('public')->exists($newsNew))->toBeFalse();

    // GalleryItem (image_path)
    $galleryOld = $storeImage->handle(UploadedFile::fake()->image('g1.jpg'), MediaDirectory::Gallery);
    $galleryNew = $storeImage->handle(UploadedFile::fake()->image('g2.jpg'), MediaDirectory::Gallery);
    $galleryItem = GalleryItem::query()->create([
        'title' => 'Galeri',
        'image_path' => $galleryOld,
        'description' => 'Keterangan',
    ]);
    $galleryItem->update(['image_path' => $galleryNew]);
    expect(Storage::disk('public')->exists($galleryOld))->toBeFalse()
        ->and(Storage::disk('public')->exists($galleryNew))->toBeTrue()
        ->and($galleryItem->image_url)->toBe(Storage::disk('public')->url($galleryNew));
    $galleryItem->delete();
    expect(Storage::disk('public')->exists($galleryNew))->toBeFalse();

    // Pillar (avatar_path)
    $pillarOld = $storeImage->handle(UploadedFile::fake()->image('p1.png'), MediaDirectory::Pillars);
    $pillarNew = $storeImage->handle(UploadedFile::fake()->image('p2.jpg'), MediaDirectory::Pillars);
    $pillar = Pillar::query()->create([
        'title' => 'Pilar Satu',
        'description' => 'Deskripsi',
        'avatar_path' => $pillarOld,
        'sort_order' => 1,
    ]);
    $pillar->update(['avatar_path' => $pillarNew]);
    expect(Storage::disk('public')->exists($pillarOld))->toBeFalse()
        ->and(Storage::disk('public')->exists($pillarNew))->toBeTrue()
        ->and($pillar->avatar_url)->toBe(Storage::disk('public')->url($pillarNew));
    $pillar->delete();
    expect(Storage::disk('public')->exists($pillarNew))->toBeFalse();

    // HomepageMedia (image_path) + HomepageSlot relationship safety
    $heroOld = $storeImage->handle(UploadedFile::fake()->image('h1.jpg'), MediaDirectory::Homepage);
    $heroNew = $storeImage->handle(UploadedFile::fake()->image('h2.webp'), MediaDirectory::Homepage);
    $media = HomepageMedia::query()->create([
        'title' => 'Hero Utama',
        'position' => HomepagePosition::Hero,
        'image_path' => $heroOld,
    ]);
    $slot = HomepageSlot::query()->create([
        'slot' => HomepagePosition::Hero,
        'homepage_media_id' => $media->id,
    ]);
    $media->update(['image_path' => $heroNew]);
    expect(Storage::disk('public')->exists($heroOld))->toBeFalse()
        ->and(Storage::disk('public')->exists($heroNew))->toBeTrue()
        ->and($media->image_url)->toBe(Storage::disk('public')->url($heroNew));
    $media->delete();
    expect(Storage::disk('public')->exists($heroNew))->toBeFalse()
        ->and($slot->fresh()->homepage_media_id)->toBeNull();
});

it('handles missing old files gracefully and refuses to delete files outside managed directories', function () {
    Storage::fake('public');

    Storage::disk('public')->put('unrelated/important.txt', 'keep me');
    Storage::disk('public')->put('osis/other/foreign.jpg', 'keep me too');

    $deleteImage = app(DeleteImage::class);

    expect($deleteImage->handle(null))->toBeFalse()
        ->and($deleteImage->handle(''))->toBeFalse()
        ->and($deleteImage->handle('osis/members/missing-file.jpg'))->toBeFalse()
        ->and($deleteImage->handle('unrelated/important.txt'))->toBeFalse()
        ->and($deleteImage->handle('osis/other/foreign.jpg'))->toBeFalse()
        ->and($deleteImage->handle('../unrelated/important.txt'))->toBeFalse()
        ->and($deleteImage->handle('osis/members/../unrelated/important.txt'))->toBeFalse()
        ->and($deleteImage->handle('https://example.com/osis/members/test.jpg'))->toBeFalse();

    expect(Storage::disk('public')->exists('unrelated/important.txt'))->toBeTrue()
        ->and(Storage::disk('public')->exists('osis/other/foreign.jpg'))->toBeTrue();

    $division = Division::query()->create(['name' => 'Humas', 'sort_order' => 1]);
    $member = Member::query()->create([
        'division_id' => $division->id,
        'name' => 'Aisyah',
        'gender' => Gender::Female,
        'photo_path' => 'osis/members/already-gone.jpg',
        'vision_mission' => 'Visi',
    ]);

    $replacementPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('replacement.jpg'),
        MediaDirectory::Members,
    );

    $member->update(['photo_path' => $replacementPath]);
    expect(Storage::disk('public')->exists($replacementPath))->toBeTrue();

    Storage::disk('public')->delete($replacementPath);
    expect($member->delete())->toBeTrue();
});

it('preserves existing image files on non-image updates and cleans up correctly on database transaction rollback', function () {
    Storage::fake('public');

    $storeImage = app(StoreImage::class);
    $division = Division::query()->create(['name' => 'Pendidikan', 'sort_order' => 1]);
    $originalPath = $storeImage->handle(UploadedFile::fake()->image('original.jpg'), MediaDirectory::Members);

    $member = Member::query()->create([
        'division_id' => $division->id,
        'name' => 'Nayla',
        'gender' => Gender::Female,
        'photo_path' => $originalPath,
        'vision_mission' => 'Visi awal',
    ]);

    $member->update(['name' => 'Nayla Putri']);
    expect(Storage::disk('public')->exists($originalPath))->toBeTrue();

    $rolledBackNewPath = null;

    try {
        DB::transaction(function () use ($member, $storeImage, &$rolledBackNewPath): void {
            $rolledBackNewPath = $storeImage->handle(
                UploadedFile::fake()->image('new.jpg'),
                MediaDirectory::Members,
            );

            $member->update(['photo_path' => $rolledBackNewPath]);

            throw new RuntimeException('Simulated persistence failure');
        });
    } catch (RuntimeException) {
        // Expected rollback trigger.
    }

    expect($member->fresh()->photo_path)->toBe($originalPath)
        ->and(Storage::disk('public')->exists($originalPath))->toBeTrue()
        ->and($rolledBackNewPath)->not->toBeNull()
        ->and(Storage::disk('public')->exists($rolledBackNewPath))->toBeFalse();

    try {
        DB::transaction(function () use ($member): void {
            $member->delete();

            throw new RuntimeException('Simulated delete rollback');
        });
    } catch (RuntimeException) {
        // Expected rollback trigger.
    }

    expect(Member::query()->whereKey($member->id)->exists())->toBeTrue()
        ->and(Storage::disk('public')->exists($originalPath))->toBeTrue();
});

class TestRequiredImageUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'image' => ImageUploadRules::required(),
        ];
    }
}
