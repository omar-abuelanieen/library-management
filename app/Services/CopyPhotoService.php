<?php
// app/Services/CopyPhotoService.php
namespace App\Services;

use App\Exceptions\ConflictException;
use App\Models\Copy;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class CopyPhotoService
{
    // عدّل الـ namespace والـ ميثود حسب ImageStore بتاعك (الافتراض: add($model, $file, $collection): Media)
    public function __construct(private ImageStore $images) {}

    public function query(Copy $copy): MorphMany
    {
        return $copy->media()
            ->where('collection_name', Copy::PHOTOS)
            ->orderBy('order_column')
            ->orderBy('id');
    }

    public function add(Copy $copy, UploadedFile $file): Media
    {
        return DB::transaction(function () use ($copy, $file) {
            Copy::whereKey($copy->id)->lockForUpdate()->firstOrFail();

            if ($this->query($copy)->count() >= Copy::MAX_PHOTOS) {
                throw new ConflictException('A copy cannot have more than '.Copy::MAX_PHOTOS.' photos.', 'photo_limit_reached');
            }

            return call_user_func([$this->images, 'add'], $copy, $file, Copy::PHOTOS);
        });
    }

    public function delete(Copy $copy, int $photoId): void
    {
        $media = $this->query($copy)->findOrFail($photoId);

        $media->delete();   // medialibrary بيمسح ملفات الصورة مع صفها
    }
}
