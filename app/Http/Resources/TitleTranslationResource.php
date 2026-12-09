<?php
// app/Http/Resources/TitleTranslationResource.php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TitleTranslationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'locale' => $this->locale,
            'name' => $this->name,
            'subtitle' => $this->subtitle,
            'description' => $this->description,
        ];
    }
}
