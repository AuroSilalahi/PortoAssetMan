<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTenantRequest extends FormRequest
{
    use ValidatesTenantIdentity;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => $this->normalizePhone($this->input('phone')),
        ]);
    }

    public function rules(): array
    {
        return [

            'tenant_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('m_penyewa')
                    ->ignore($this->tenant)
            ],

            'name' => ['required', 'string', 'max:150'],

            'nik' => [
                'bail',
                'required',
                'digits:16',
                $this->nikOfDeletedTenant(),
                Rule::unique('m_penyewa')->ignore($this->tenant),
            ],

            'phone' => ['required', 'regex:'.self::PHONE_PATTERN],

            'email' => 'nullable|email',
            'address' => 'nullable|string',
            'npwp' => 'nullable|string',
            'emergency_contact' => 'nullable|string',
            'notes' => 'nullable|string'
        ];
    }

    public function messages(): array
    {
        return $this->identityMessages();
    }
}
