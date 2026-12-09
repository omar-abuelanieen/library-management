<?php
// app/Services/ImageStore.php
namespace App\Services;

use App\Support\ImageSanitizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

class ImageStore
{
    public function __construct(private ImageSanitizer $sanitizer) {}

    // collection singleFile بتستبدل القديم لوحدها، والعادية (gallery) بتضيف
    public function store(Model&HasMedia $model, string $collection, UploadedFile $file): Media
    {
        [$tmp, $ext] = $this->sanitizer->sanitize($file);
        $lastId = $model->media()->max('id') ?? 0;

        try {
            return $model->addMedia($tmp)
                ->usingFileName(Str::uuid().'.'.$ext)
                ->toMediaCollection($collection);
        } catch (Throwable $e) {
            $model->media()->where('id', '>', $lastId)->get()->each->delete();
            throw $e;
        } finally {
            if (file_exists($tmp)) {
                unlink($tmp);
            }
        }
    }

    public function clear(Model&HasMedia $model, string $collection): void
    {
        $model->clearMediaCollection($collection);
    }
}
