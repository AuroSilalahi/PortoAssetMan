<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTenantRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tenant_code' => 'required|string|max:30|unique:m_penyewa,tenant_code',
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
