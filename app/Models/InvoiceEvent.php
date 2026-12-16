<?php
namespace App\Models;

use App\Enums\InvoiceEventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceEvent extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['invoice_id', 'type', 'reason', 'user_id'];

    protected function casts(): array
    {
        return ['type' => InvoiceEventType::class];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
