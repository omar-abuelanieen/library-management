<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Astrotomic\Translatable\Translatable;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\InteractsWithMedia;

class Title extends Model implements TranslatableContract,HasMedia
{
    use Translatable, SoftDeletes, InteractsWithMedia;

    public array $translatedAttributes = ['name', 'subtitle', 'description'];

    protected $fillable = ['category_id', 'isbn'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function authors()
    {
        return $this->belongsToMany(Author::class)->withPivot('role')->withTimestamps();
    }
 public const GALLERY_LIMIT = 8;

  public function registerMediaCollections(): void
{
    $this->addMediaCollection('cover')->singleFile();
    $this->addMediaCollection('gallery');
}
    public function copies(): HasMany
{
    return $this->hasMany(Copy::class);
}
}
