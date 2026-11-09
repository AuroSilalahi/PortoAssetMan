<?php

namespace App\Http\Requests\Asset;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssetRequest extends FormRequest
{
    public const MAX_PHOTOS = 5;

    /** Maximum size per photo, in kilobytes (5 MB). */
    public const MAX_PHOTO_KB = 5120;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input('asset_code');
        $acquisitionValue = $this->input('acquisition_value');

        if (is_string($code)) {
            $this->merge(['asset_code' => trim($code)]);
        }

        if (is_string($acquisitionValue)) {
            $this->merge([
                'acquisition_value' => str_replace('.', '', $acquisitionValue),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'asset_code'        => ['nullable', 'string', 'max:50', 'unique:m_aset,asset_code'],
            'asset_name'        => ['required', 'string', 'max:150'],
            'asset_cat_id'      => ['required', 'exists:r_asset_catg,id'],
            'wilayah_id'        => ['required', 'exists:r_wilayah,id'],
            'address'           => ['required', 'string'],
            'latitude'          => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'         => ['nullable', 'numeric', 'between:-180,180'],
            'status'            => ['required', 'in:Available,Occupied,Maintenance,Reserved'],
            'purchase_date'     => ['nullable', 'date'],
            'acquisition_value' => ['nullable', 'numeric', 'min:0'],
            'notes'             => ['nullable', 'string'],

            'photos'            => ['nullable', 'array', 'max:' . self::MAX_PHOTOS],
            'photos.*'          => [
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:' . self::MAX_PHOTO_KB,
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'asset_cat_id' => 'category',
            'wilayah_id'   => 'wilayah',
            'photos.*'     => 'photo',
        ];
    }

    public function messages(): array
    {
        return [
            'photos.max'       => 'You can upload at most ' . self::MAX_PHOTOS . ' photos at a time.',
            'photos.*.uploaded' => 'A photo failed to upload. Make sure each photo is under 5 MB.',
            'photos.*.image'   => 'Each photo must be an image (JPG, PNG, or WEBP).',
            'photos.*.mimes'   => 'Each photo must be a JPG, JPEG, PNG, or WEBP file.',
            'photos.*.max'     => 'Each photo must not be larger than 5 MB.',
        ];
    }
}
