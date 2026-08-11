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
                'max:50',
                Rule::unique('m_aset', 'asset_code')->ignore($this->asset),
            ],
            'asset_name' => 'required|string|max:150',
            'asset_cat_id' => 'required|exists:r_asset_catg,id',
            'wilayah_id' => 'required|exists:r_wilayah,id',
            'address' => 'required|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'status' => 'required|in:Available,Occupied,Maintenance,Reserved',
            'purchase_date' => 'nullable|date',
            'acquisition_value' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ];
    }
}
