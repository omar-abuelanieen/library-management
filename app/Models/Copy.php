<?php
namespace App\Models;

use App\Enums\CopyAcquisition;
use App\Enums\CopyStatus;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Copy extends Model implements HasMedia
{
    use InteractsWithMedia;

    public const PHOTOS = 'condition_photos';
    public const MAX_PHOTOS = 10;

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::PHOTOS);
    }
    protected $fillable = ['title_id', 'barcode', 'acquisition', 'purchase_order_line_id', 'unit_number'];

    protected function casts(): array
    {
        return [
            'status' => CopyStatus::class,
            'acquisition' => CopyAcquisition::class,
        ];
    }

    public function title(): BelongsTo
    {
        return $this->belongsTo(Title::class)->withTrashed();
    }

    public function purchaseOrderLine(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderLine::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }
    public function reservations(): HasMany
{
    return $this->hasMany(Reservation::class, 'copies_id');
}

public function borrowings(): HasMany
{
    return $this->hasMany(Borrowing::class, 'copies_id');
}
}
