<?php
namespace App\Http\Resources\Concerns;

use App\Enums\Locale;
use Illuminate\Database\Eloquent\Model;

/** @property Model $resource */
trait DescribesTranslation
{
    protected function translationInfo(?Model $translation): array
    {
        $present = $this->resource->getRelationValue('translations')->pluck('locale')->all();

        return [
            'language' => $translation?->locale,
            'is_fallback' => $translation !== null && $translation->locale !== app()->getLocale(),
            'missing_translations' => array_values(array_diff(Locale::codes(), $present)),
        ];
    }
}
