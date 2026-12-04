<?php

namespace App\Http\Requests\Tenant;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTenantRequest extends FormRequest
{
    use ValidatesTenantIdentity;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([

            'use_existing_tenant' => $this->boolean('use_existing_tenant'),
            'receive_payment' => $this->boolean('receive_payment'),


            'phone' => $this->normalizePhone($this->input('phone')),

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
        $isNewTenant = ! $this->boolean('use_existing_tenant');

        return [

            'use_existing_tenant' => ['boolean'],

            'existing_tenant_id' => [
                'nullable',
                'required_if:use_existing_tenant,true',
                'exists:m_penyewa,id',
            ],

            'name' => $isNewTenant
                ? ['required', 'string', 'max:150']
                : ['nullable'],

            'nik' => $isNewTenant
                ? [
                    'bail',
                    'required',
                    'digits:16',
                    $this->nikOfDeletedTenant(),
                    Rule::unique('m_penyewa', 'nik'),
                ]
                : ['nullable'],

            'phone' => $isNewTenant
                ? ['required', 'regex:'.self::PHONE_PATTERN]
                : ['nullable'],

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

    public function messages(): array
    {
        return $this->identityMessages();
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $cycle = $this->input('billing_cycle');

            if (
                in_array($cycle, ['Weekly', 'Monthly', 'Yearly'], true)
                && filled($this->input('start_date'))
                && filled($this->input('end_date'))
                && ! $validator->errors()->hasAny(['billing_cycle', 'start_date', 'end_date'])
            ) {
                $start = Carbon::parse($this->input('start_date'))->startOfDay();

                $expectedEnd = match ($cycle) {
                    'Weekly' => $start->copy()->addWeek(),
                    'Monthly' => $start->copy()->addMonth(),
                    'Yearly' => $start->copy()->addYear(),
                };

                if (! Carbon::parse($this->input('end_date'))->startOfDay()->equalTo($expectedEnd)) {
                    $unit = ['Weekly' => 'week', 'Monthly' => 'month', 'Yearly' => 'year'][$cycle];

                    $validator->errors()->add(
                        'billing_cycle',
                        "The end date does not match the {$cycle} billing cycle. It must be exactly one {$unit} "
                        .'after the start date. Choose the billing cycle again to recalculate it.'
                    );
                }
            }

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
