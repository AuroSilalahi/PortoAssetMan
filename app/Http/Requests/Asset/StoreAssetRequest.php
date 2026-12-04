<?php

namespace App\Http\Requests\Asset;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssetRequest extends FormRequest
{
    public const MAX_PHOTOS = 5;

    public const MAX_PHOTO_KB = 5120;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        $code = $this->input('asset_code');

        if (is_string($code)) {
            $merge['asset_code'] = trim($code);
        }

        $value = $this->input('acquisition_value');

        if (is_string($value)) {
            $merge['acquisition_value'] = $this->normalizeRupiah($value);
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    private function normalizeRupiah(string $value): ?string
    {
        $clean = trim(preg_replace('/^\s*rp\.?\s*/i', '', $value));

        if ($clean === '') {
            return null;
        }

        if (str_contains($clean, ',')) {
            return str_replace(',', '.', str_replace('.', '', $clean));
        }

        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $clean)) {
            return str_replace('.', '', $clean);
        }

        return $clean;
    }

    public function rules(): array
    {
        return [
            'asset_code'        => ['nullable', 'string', 'max:50', 'unique:m_aset,asset_code'],
            'asset_name'        => ['required', 'string', 'max:150'],
            'asset_cat_id'      => ['required', 'exists:r_asset_catg,id'],
            'wilayah_id'        => ['required', 'exists:r_wilayah,id'],
            'address'           => ['required', 'string'],
            'latitude'          => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude'         => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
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
