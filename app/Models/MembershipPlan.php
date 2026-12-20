<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MembershipPlan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'fee_minor', 'duration_days', 'borrowing_limit',
        'reservation_limit', 'borrow_days', 'is_active','lost_after_days'
    ];

    protected function casts(): array
    {
        return [
            'fee_minor' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
