<?php

namespace App\Concerns;

use App\Actions\Media\DeleteImage;
use App\Actions\Media\ResolveImageUrl;
use App\Enums\MediaDirectory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-require-extends Model
 */
trait ManagesImageFiles
{
    /**
     * Register model lifecycle hooks to delete replaced and orphaned image files after commit.
     */
    protected static function bootManagesImageFiles(): void
    {
        static::updated(function (self $model): void {
            $column = $model->imagePathColumn();

            if (! $model->wasChanged($column)) {
                return;
            }

            $previousPath = $model->getRawOriginal($column);

            if (! is_string($previousPath) || $previousPath === '') {
                return;
            }

            static::deleteImageAfterCommit($model, $column, $previousPath);
        });

        static::deleted(function (self $model): void {
            $column = $model->imagePathColumn();
            $path = $model->getRawOriginal($column) ?? $model->getAttribute($column);

            if (! is_string($path) || $path === '') {
                return;
            }

            static::deleteImageAfterCommit($model, $column, $path);
        });
    }

    /**
     * Get the database column storing the relative image path.
     */
    abstract public function imagePathColumn(): string;

    /**
     * Get the public disk media directory for this model.
     */
    abstract public static function mediaDirectory(): MediaDirectory;

    /**
     * Resolve the public URL for this model's image, falling back to the local placeholder.
     */
    public function resolveImageUrl(): string
    {
        $path = $this->getAttribute($this->imagePathColumn());

        return app(ResolveImageUrl::class)->handle(is_string($path) ? $path : null);
    }

    /**
     * Schedule deletion of a managed image file once the active transaction commits,
     * provided no remaining record references the same path.
     */
    protected static function deleteImageAfterCommit(Model $model, string $column, string $path): void
    {
        $delete = static function () use ($model, $column, $path): bool {
            if ($model->newQuery()->where($column, $path)->exists()) {
                return false;
            }

            return app(DeleteImage::class)->handle($path);
        };

        if (app()->bound('db.transactions')) {
            DB::afterCommit($delete);

            return;
        }

        $delete();
    }
}
