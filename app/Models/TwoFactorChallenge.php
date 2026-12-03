<?php
// app/Models/TwoFactorChallenge.php
namespace App\Models;

use App\Enums\TwoFactorChannel;
use App\Enums\TwoFactorPurpose;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TwoFactorChallenge extends Model
{
    use HasUlids;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'purpose' => TwoFactorPurpose::class,
            'channel' => TwoFactorChannel::class,
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
