<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAssetRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'asset_code' => 'required|string|max:50|unique:m_asset,asset_code',
            'asset_name' => 'required|string|max:150',
            'asset_cat_id' => 'required|exists:r_asset_cat,id',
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
