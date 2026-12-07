<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PhoneNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) || strlen($value) > 32 || !preg_match('/\A\+?(?:[ ()-]*[0-9]){7,15}[ ()-]*\z/', $value)) {
            $fail('Введите номер телефона с 7–15 цифрами и не более 32 символов.');
        }
    }
}
