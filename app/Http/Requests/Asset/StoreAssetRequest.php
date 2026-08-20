<?php

namespace App\Http\Requests\Asset;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'asset_code' => 'required|string|max:50|unique:m_aset,asset_code',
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
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ];
    }
}