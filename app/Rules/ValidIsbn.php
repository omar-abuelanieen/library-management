<?php
// app/Rules/ValidIsbn.php
namespace App\Rules;

use App\Support\Isbn;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidIsbn implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || Isbn::normalize($value) === null) {
            $fail('catalogue.invalid_isbn')->translate();
        }
    }
}
