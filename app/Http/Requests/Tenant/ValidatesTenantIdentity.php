<?php

namespace App\Http\Requests\Tenant;

use App\Models\Tenant;
use Closure;

trait ValidatesTenantIdentity
{
    protected const PHONE_PATTERN = '/^0\d{9,12}$/';

    protected function normalizePhone(mixed $phone): ?string
    {
        if (! is_string($phone)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }

        return str_starts_with($digits, '0') ? $digits : '0'.$digits;
    }

    protected function nikOfDeletedTenant(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (Tenant::onlyTrashed()->where('nik', $value)->exists()) {
                $fail('A deleted tenant already has this NIK. Restore that tenant instead of creating a new one.');
            }
        };
    }

    protected function identityMessages(): array
    {
        return [
            'nik.digits' => 'The NIK must be exactly 16 digits.',
            'nik.required' => 'The NIK is required to identify the tenant.',
            'phone.required' => 'The phone number is required.',
            'phone.regex' => 'Enter an Indonesian phone number starting with 0 (for example 08123456789).',
        ];
    }
}
