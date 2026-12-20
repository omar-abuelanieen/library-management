<?php

namespace App\Payments\Paymob;

use Illuminate\Support\Arr;

final class PaymobHmac
{
    private const FIELDS = [
        'amount_cents', 'created_at', 'currency', 'error_occured', 'has_parent_transaction',
        'id', 'integration_id', 'is_3d_secure', 'is_auth', 'is_capture', 'is_refunded',
        'is_standalone_payment', 'is_voided', 'order.id', 'owner', 'pending',
        'source_data.pan', 'source_data.sub_type', 'source_data.type', 'success',
    ];

    public static function valid(array $obj, ?string $received): bool
    {
        $secret = (string) config('paymob.hmac_secret');

        if ($secret === '' || ! $received) {
            return false;
        }

        $string = '';
        foreach (self::FIELDS as $field) {
            $value = Arr::get($obj, $field);
            $string .= is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
        }

        return hash_equals(hash_hmac('sha512', $string, $secret), strtolower($received));
    }
}
