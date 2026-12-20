<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FineReversal extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['fine_id', 'reason', 'created_by'];

    public function fine(): BelongsTo
    {
        return $this->belongsTo(Fine::class);
    }
}