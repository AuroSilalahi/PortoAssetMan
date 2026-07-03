<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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

            'name' => 'required|string',
            'nik' => [
                'required',
                'string',
                'max:20',
                Rule::unique('m_penyewa')->ignore($this->tenant),
            ],
            'phone' => 'nullable|string',
            'email' => 'nullable|email',
            'address' => 'nullable|string',
            'npwp' => 'nullable|string',
            'emergency_contact' => 'nullable|string',
            'notes' => 'nullable|string'
        ];
    }
}