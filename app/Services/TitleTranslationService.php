<?php
// app/Services/TitleTranslationService.php
namespace App\Services;

use App\Exceptions\ConflictException;
use App\Models\Title;
use App\Models\TitleTranslation;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class TitleTranslationService
{
    public function put(Title $title, string $locale, array $data): TitleTranslation
    {
        return DB::transaction(function () use ($title, $locale, $data) {
            $this->lockTitle($title);

            return $title->translations()->updateOrCreate(['locale' => $locale], [
                'name' => $data['name'],
                'subtitle' => $data['subtitle'] ?? null,
                'description' => $data['description'] ?? null,
            ]);
        });
    }

    public function delete(Title $title, string $locale): void
    {
        DB::transaction(function () use ($title, $locale) {
            $this->lockTitle($title);

            if ($locale === config('translatable.fallback_locale')) {
                throw new ConflictException(
                    'The default-language translation cannot be deleted.',
                    'default_translation_required',
                );
            }

            if ($title->translations()->where('locale', $locale)->delete() === 0) {
                throw (new ModelNotFoundException)->setModel(TitleTranslation::class);
            }
        });
    }

    private function lockTitle(Title $title): void
    {
        Title::whereKey($title->id)->lockForUpdate()->firstOrFail();
    }
}
