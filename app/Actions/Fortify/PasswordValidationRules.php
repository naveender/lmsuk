<?php

namespace App\Actions\Fortify;

use Closure;
use Illuminate\Validation\Rules\Password;

trait PasswordValidationRules
{
    /**
     * Common weak passwords rejected even if length/regex would otherwise pass.
     */
    private const BLOCKED_PASSWORDS = [
        'password',
        'password1',
        'password123',
        'password1234',
        'qwerty123',
        '12345678',
        '123456789',
        'admin123',
        'admin1234',
        'welcome1',
        'welcome123',
        'letmein123',
        'changeme1',
    ];

    /**
     * Get the validation rules used to validate passwords.
     *
     * @return array<int, \Illuminate\Contracts\Validation\Rule|array<mixed>|string>
     */
    protected function passwordRules(): array
    {
        return [
            'required',
            'string',
            Password::min(8)->letters()->mixedCase()->numbers(),
            function (string $attribute, mixed $value, Closure $fail): void {
                if (in_array(strtolower((string) $value), self::BLOCKED_PASSWORDS, true)) {
                    $fail('The :attribute is too common. Please choose a stronger password.');
                }
            },
            'confirmed',
        ];
    }
}
