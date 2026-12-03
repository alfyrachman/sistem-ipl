<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class IndonesianPhone implements ValidationRule
{
    /**
     * Accepts Indonesian mobile numbers in common formats, for example:
     * 081234567890, 6281234567890, +6281234567890, or 81234567890.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^(?:\+?62|0)?8[0-9]{8,12}$/', $value) !== 1) {
            $fail('Nomor HP tidak valid.');
        }
    }
}
