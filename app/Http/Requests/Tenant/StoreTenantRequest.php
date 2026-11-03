<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([

            /*
            |--------------------------------------------------------------------------
            | Checkbox
            |--------------------------------------------------------------------------
            */

            'use_existing_tenant' => $this->boolean('use_existing_tenant'),
            'receive_payment' => $this->boolean('receive_payment'),

            /*
            |--------------------------------------------------------------------------
            | Currency
            |--------------------------------------------------------------------------
            */

            'price' => $this->price
                ? str_replace('.', '', $this->price)
                : null,

            'deposit' => $this->deposit
                ? str_replace('.', '', $this->deposit)
                : null,

            'paid_amount' => $this->paid_amount
                ? str_replace('.', '', $this->paid_amount)
                : null,

        ]);
    }

    public function rules(): array
    {
        return [

            /*
            |--------------------------------------------------------------------------
            | Existing Tenant
            |--------------------------------------------------------------------------
            */

            'use_existing_tenant' => ['boolean'],

            'existing_tenant_id' => [
                'nullable',
                'required_if:use_existing_tenant,true',
                'exists:m_penyewa,id',
            ],

            /*
            |--------------------------------------------------------------------------
            | New Tenant
            |--------------------------------------------------------------------------
            */

            'name' => [
                'required_unless:use_existing_tenant,true',
                'nullable',
                'string',
                'max:150',
            ],

            'nik' => [
                'required_unless:use_existing_tenant,true',
                'nullable',
                'digits:16',
                Rule::unique('m_penyewa', 'nik'),
            ],

            'phone' => [
                'nullable',
                'digits_between:9,13',
            ],

            'email' => [
                'nullable',
                'email',
                'max:100',
            ],

            'address' => [
                'nullable',
                'string',
            ],

            'npwp' => [
                'nullable',
                'string',
                'max:30',
            ],

            'emergency_contact' => [
                'nullable',
                'string',
                'max:100',
            ],

            'notes' => [
                'nullable',
                'string',
            ],

            /*
            |--------------------------------------------------------------------------
            | Rental
            |--------------------------------------------------------------------------
            */

            'asset_id' => [
                'required',
                'exists:m_aset,id',
            ],

            'billing_cycle' => [
                'required',
                'in:Weekly,Monthly,Yearly',
            ],

            'start_date' => [
                'required',
                'date',
            ],

            'end_date' => [
                'required',
                'date',
                'after:start_date',
            ],

            'price' => [
                'required',
                'numeric',
                'min:0',
            ],

            'deposit' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            /*
            |--------------------------------------------------------------------------
            | First Payment
            |--------------------------------------------------------------------------
            */

            'receive_payment' => [
                'boolean',
            ],

            'paid_amount' => [
                'nullable',
                'required_if:receive_payment,true',
                'numeric',
                'min:0',
            ],

            'payment_method' => [
                'nullable',
                'required_if:receive_payment,true',
                'in:Cash,Transfer,QRIS,Virtual Account',
            ],

            'payment_date' => [
                'nullable',
                'date',
            ],

            'payment_proof' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:2048',
            ],

        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ((float) $this->input('paid_amount', 0) > 0 && blank($this->input('payment_date'))) {
                $validator->errors()->add('payment_date', 'A payment date is required when a payment amount is entered.');
            }

            $price = (float) str_replace('.', '', $this->input('price', 0));
            $paidAmount = (float) str_replace('.', '', $this->input('paid_amount', 0));

            if ($paidAmount > $price) {
                $validator->errors()->add('paid_amount', 'Paid amount cannot exceed the invoice amount. Penalties are calculated separately.');
            }
        });
    }
}
