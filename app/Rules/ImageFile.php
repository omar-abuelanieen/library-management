<?php
namespace App\Rules;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class ImageFile
{
    public static function rules(): array
    {
        return [
            'required',
            File::image()
                ->types(['jpg', 'jpeg', 'png', 'webp'])   // SVG مرفوض
                ->max(5 * 1024)
                ->dimensions(
                    Rule::dimensions()->minWidth(200)->minHeight(200)
                        ->maxWidth(4000)->maxHeight(4000)
                ),
        ];
    }
}
