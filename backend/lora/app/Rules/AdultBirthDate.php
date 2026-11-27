<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class AdultBirthDate implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $today = today()->toDateString();
        if ($value > $today) {
            $fail('لا يمكن أن يكون تاريخ الميلاد في المستقبل.');

            return;
        }

        $minimumBirthDate = today()->subYearsNoOverflow(18)->toDateString();
        if ($value > $minimumBirthDate) {
            $fail('عذرًا، لا يمكن تسجيل مريض يقل عمره عن 18 سنة.');
        }
    }
}
