<?php
namespace App\Models;

use App\Enums\FineType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Fine extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['user_id', 'type', 'amount_minor', 'reason', 'source_type', 'source_id', 'created_by'];

    protected function casts(): array
    {
        return [
            'type'         => FineType::class,
            'amount_minor' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }
    public function reversal(): HasOne
    {
        return $this->hasOne(FineReversal::class);
    }
}
