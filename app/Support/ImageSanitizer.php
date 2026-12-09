<?php
// app/Support/ImageSanitizer.php
namespace App\Support;

use Illuminate\Http\UploadedFile;
use RuntimeException;

class ImageSanitizer
{
    /** يرجّع [مسار الملف النضيف المؤقت, الامتداد] */
    public function sanitize(UploadedFile $file): array
    {
        $info = @getimagesize($file->getRealPath());

        if ($info === false) {
            throw new RuntimeException('The file is not a valid image.');
        }

        $mime = $info['mime'];
        $image = @imagecreatefromstring(file_get_contents($file->getRealPath()));

        if ($image === false) {
            throw new RuntimeException('The image could not be decoded.');
        }

        // الموبايل بيخزن الاتجاه في الـ EXIF، لازم نطبّقه قبل ما نمسحه وإلا الصورة هتطلع مقلوبة
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $orientation = @exif_read_data($file->getRealPath())['Orientation'] ?? 1;
            $image = match ($orientation) {
                3 => imagerotate($image, 180, 0),
                6 => imagerotate($image, -90, 0),
                8 => imagerotate($image, 90, 0),
                default => $image,
            };
        }

        $tmp = tempnam(sys_get_temp_dir(), 'img');

        match ($mime) {
            'image/jpeg' => [imagejpeg($image, $tmp, 85), $ext = 'jpg'],
            'image/png'  => [$this->savePng($image, $tmp), $ext = 'png'],
            'image/webp' => [imagewebp($image, $tmp, 85), $ext = 'webp'],
            default      => throw new RuntimeException('Unsupported image type.'),
        };

        imagedestroy($image);

        return [$tmp, $ext];
    }

    private function savePng($image, string $path): bool
    {
        imagealphablending($image, false);
        imagesavealpha($image, true);   // يحافظ على الشفافية

        return imagepng($image, $path, 6);
    }
}
