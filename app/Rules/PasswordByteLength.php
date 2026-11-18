<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PasswordByteLength implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (config('hashing.driver') === 'bcrypt' && is_string($value) && strlen($value) > 72) {
            $fail('La contraseña supera el límite de 72 bytes. Usa una contraseña más corta, especialmente si contiene emojis o caracteres acentuados.');
        }
    }
}
