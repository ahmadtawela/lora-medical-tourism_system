<?php

namespace Tests\Unit;

use App\Rules\AdultBirthDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class AdultBirthDateTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_accepts_the_exact_eighteenth_birthday(): void
    {
        Carbon::setTestNow('2026-11-19');

        $this->assertTrue($this->validateBirthDate('2008-11-19')->passes());
    }

    public function test_it_rejects_a_date_one_day_before_the_eighteenth_birthday(): void
    {
        Carbon::setTestNow('2026-11-19');

        $validator = $this->validateBirthDate('2008-11-20');

        $this->assertFalse($validator->passes());
        $this->assertSame(
            ['عذرًا، لا يمكن تسجيل مريض يقل عمره عن 18 سنة.'],
            $validator->errors()->get('birth_date')
        );
    }

    public function test_it_handles_a_leap_day_birthday_without_timezone_shifts(): void
    {
        Carbon::setTestNow('2026-03-01');

        $this->assertTrue($this->validateBirthDate('2008-02-29')->passes());
    }

    public function test_it_rejects_future_and_invalid_birth_dates(): void
    {
        Carbon::setTestNow('2026-11-19');

        $futureDate = $this->validateBirthDate('2026-11-20');
        $invalidDate = $this->validateBirthDate('2008-02-30');

        $this->assertSame(['لا يمكن أن يكون تاريخ الميلاد في المستقبل.'], $futureDate->errors()->get('birth_date'));
        $this->assertFalse($invalidDate->passes());
    }

    private function validateBirthDate(?string $birthDate)
    {
        return Validator::make(
            ['birth_date' => $birthDate],
            ['birth_date' => ['bail', 'nullable', 'date_format:Y-m-d', new AdultBirthDate()]]
        );
    }
}
