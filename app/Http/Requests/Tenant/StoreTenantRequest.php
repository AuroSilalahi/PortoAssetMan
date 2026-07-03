<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

class StoreTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'price' => $this->price
                ? str_replace('.', '', $this->price)
                : null,

            'deposit' => $this->deposit
                ? str_replace('.', '', $this->deposit)
                : null,
        ]);
    }

    public function rules(): array
    {
        return [

            /*
            |--------------------------------------------------------------------------
            | Tenant
            |--------------------------------------------------------------------------
            */

            // tenant_code is generated automatically
            'name' => 'required|string|max:150',

            'nik' => 'required|digits:16|unique:m_penyewa,nik',

            'phone' => 'nullable|digits_between:9,13',

            'email' => 'nullable|email|max:100',

            'address' => 'nullable|string',

            'npwp' => 'nullable|string|max:30',

            'emergency_contact' => 'nullable|string|max:100',

            'notes' => 'nullable|string',


            /*
            |--------------------------------------------------------------------------
            | Rental
            |--------------------------------------------------------------------------
            */

            'asset_id' => 'required|exists:m_aset,id',

            // contract_number is generated automatically

            'billing_cycle' => 'required|in:Weekly,Monthly,Yearly',

            'start_date' => 'required|date',

            'end_date' => 'required|date|after:start_date',

            'price' => 'required|numeric|min:0',

            'deposit' => 'nullable|numeric|min:0',

        ];
    }
}