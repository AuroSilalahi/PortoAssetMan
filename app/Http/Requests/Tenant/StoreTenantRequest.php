<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

class StoreTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tenant_code' => 'required|string|max:30|unique:m_tenant,tenant_code',
            'name' => 'required|string',
            'nik' => 'required|string|max:20|unique:m_tenant,nik',
            'phone' => 'nullable|string',
            'email' => 'nullable|email',
            'address' => 'nullable|string',
            'npwp' => 'nullable|string',
            'emergency_contact' => 'nullable|string',
            'notes' => 'nullable|string'
        ];
    }
}