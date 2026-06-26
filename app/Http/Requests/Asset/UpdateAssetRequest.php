<?php

namespace App\Http\Requests\Asset;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [

            'asset_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('m_asset')
                    ->ignore($this->asset)
            ],

            'asset_name'        => 'required|string|max:255',
            'asset_cat_id' => 'required|exists:r_asset_cat,id',
            'wilayah_id'        => 'required|exists:r_wilayah,id',
            'address'           => 'required|string',
            'status'            => 'required|string',
            'notes'       => 'nullable|string',
            'latitude'          => 'required|numeric',
            'longitude'         => 'required|numeric',
        ];
    }
}