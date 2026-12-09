<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TitleTranslation extends Model
{
    public $timestamps = false;
    protected $fillable = ['locale','name', 'subtitle', 'description'];
}
