<?php

namespace Database\Seeders;

use App\Enums\MediaDirectory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DemoContentSeeder extends Seeder
{
    /**
     * Determine whether demo content seeding is permitted in the active environment.
     */
    public static function shouldSeed(): bool
    {
        if (app()->isProduction()) {
            return false;
        }

        $explicitFlag = config('seeding.demo');

        if ($explicitFlag !== null) {
            return filter_var($explicitFlag, FILTER_VALIDATE_BOOL);
        }

        return app()->environment(['local', 'development']);
    }

    /**
     * Copy a bundled local demo asset onto the public disk under the OSIS directory structure.
     */
    public static function copyAssetToPublicDisk(
        string $assetFilename,
        MediaDirectory $directory,
        string $targetFilename,
    ): string {
        $sourcePath = database_path('seeders/assets/'.$assetFilename);

        if (! is_file($sourcePath)) {
            throw new RuntimeException('Bundled demo asset is missing: '.$assetFilename);
        }

        $targetPath = $directory->directory().'/'.$targetFilename;
        $disk = Storage::disk('public');

        if (! $disk->exists($targetPath)) {
            $contents = file_get_contents($sourcePath);

            if ($contents === false) {
                throw new RuntimeException('Unable to read bundled demo asset: '.$assetFilename);
            }

            $disk->put($targetPath, $contents);
        }

        return $targetPath;
    }

    /**
     * Seed local-only prototype-equivalent OSIS demo content without administrator accounts.
     */
    public function run(): void
    {
        if (! self::shouldSeed()) {
            return;
        }

        $this->call([
            DivisionSeeder::class,
            MemberSeeder::class,
            NewsArticleSeeder::class,
            GalleryItemSeeder::class,
            PillarSeeder::class,
            HomepageMediaSeeder::class,
            HomepageSlotSeeder::class,
            FinanceTransactionSeeder::class,
        ]);
    }
}
