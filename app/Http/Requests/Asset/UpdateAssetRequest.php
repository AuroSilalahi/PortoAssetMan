<?php

namespace App\Http\Requests\Asset;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Same rules as StoreAssetRequest (same tables, same limits), except:
 *  - asset_code is required and ignores the asset being edited
 *  - existing photos count toward the maximum
 */
class UpdateAssetRequest extends StoreAssetRequest
{
    public function rules(): array
    {
        $asset = $this->route('asset');
        $ignoreId = $asset instanceof Model ? $asset->getKey() : $asset;

        return array_merge(parent::rules(), [
            'asset_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('m_aset', 'asset_code')->ignore($ignoreId),
            ],
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $asset = $this->route('asset');

            if (! $asset instanceof Model) {
                return;
            }

            $incoming = count($this->file('photos', []));
            $existing = $asset->photos()->count();

            if ($incoming > 0 && $existing + $incoming > self::MAX_PHOTOS) {
                $slots = max(self::MAX_PHOTOS - $existing, 0);

                $validator->errors()->add(
                    'photos',
                    "This asset can have at most " . self::MAX_PHOTOS . " photos. "
                    . "It already has {$existing}, so you can add {$slots} more."
                );
            }
        });
    }
}