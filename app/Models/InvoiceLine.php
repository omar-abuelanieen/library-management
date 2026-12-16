<?php
namespace App\Models;

use App\Enums\InvoiceLineType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceLine extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'invoice_id', 'type', 'description', 'quantity', 'unit_amount_minor',
        'amount_minor', 'fine_id', 'membership_plan_id', 'terms',
    ];

    protected function casts(): array
    {
        return [
            'type'              => InvoiceLineType::class,
            'terms'             => 'array',
            'quantity'          => 'integer',
            'unit_amount_minor' => 'integer',
            'amount_minor'      => 'integer',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function fine(): BelongsTo
    {
        return $this->belongsTo(Fine::class);
    }

    public function membershipPlan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class)->withTrashed();
    }
}
