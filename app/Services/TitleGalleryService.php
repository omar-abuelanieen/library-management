<?php
// app/Services/TitleGalleryService.php
namespace App\Services;

use App\Exceptions\ConflictException;
use App\Models\Title;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

class TitleGalleryService
{
    public function __construct(private ImageStore $images) {}

    /** @param  \Illuminate\Http\UploadedFile[]  $files */
    public function add(Title $title, array $files): array
    {
        $added = [];

        try {
            DB::transaction(function () use ($title, $files, &$added) {
                $locked = Title::whereKey($title->id)->lockForUpdate()->firstOrFail();

                $current = $locked->getMedia('gallery')->count();

                if ($current + count($files) > Title::GALLERY_LIMIT) {
                    throw new ConflictException(
                        'The gallery cannot hold more than '.Title::GALLERY_LIMIT.' images.',
                        'gallery_limit_reached',
                    );
                }

                foreach ($files as $file) {
                    $added[] = $locked->addMedia($file)->toMediaCollection('gallery');
                }
            });
        } catch (Throwable $e) {

            foreach ($added as $media) {
                $media->delete();
            }

            throw $e;
        }

        return $added;
    }

    /** @param  int[]  $orderedIds */
    public function reorder(Title $title, array $orderedIds): void
    {
        DB::transaction(function () use ($title, $orderedIds) {
            $locked = Title::whereKey($title->id)->lockForUpdate()->firstOrFail();

            $existing = $locked->media()->where('collection_name', 'gallery')->pluck('id')->all();

            // لازم نفس الصور بالظبط، من غير زيادة ولا نقص ولا تكرار
            if (count($orderedIds) !== count($existing)
                || array_diff($orderedIds, $existing) !== []
                || array_diff($existing, $orderedIds) !== []) {
                throw new ConflictException(
                    'The order must list every gallery image exactly once.',
                    'gallery_order_mismatch',
                );
            }

            Media::setNewOrder($orderedIds);
        });
    }

    public function remove(Title $title, int $mediaId): void
    {
        $media = $title->media()
            ->where('collection_name', 'gallery')
            ->findOrFail($mediaId);

        $media->delete();
    }
}
