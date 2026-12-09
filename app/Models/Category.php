<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Astrotomic\Translatable\Translatable;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Category extends Model implements TranslatableContract,HasMedia
{
    use Translatable, InteractsWithMedia;

  public array $translatedAttributes = ['name'];

  protected $fillable = ['parent_id'];


  public function parent(){
    return $this->belongsTo(Category::class,'parent_id');
  }
  public function children(){
    return $this->hasMany(Category::class,'parent_id');
  }
  public function titles(){
    return $this->hasMany(Title::class);
  }
   public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
    }
}

