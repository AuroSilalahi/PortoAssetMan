@extends('layouts.app')

@section('content')
    @php
        $maxPhotos = \App\Http\Requests\Asset\StoreAssetRequest::MAX_PHOTOS;
        $remainingSlots = max($maxPhotos - $asset->photos->count(), 0);
    @endphp

    <div class="container mx-auto px-6 py-6">

        <x-page-header
            title="Edit Asset"
            description="Update asset details, location, condition, and photos."
        >
            <a href="{{ route('asset.index') }}"
                class="bg-gray-200 hover:bg-gray-300 text-slate-700 px-4 py-2 rounded-lg">
                Back to Assets
            </a>
        </x-page-header>

        {{-- Shown when the controller catches an S3 / database failure --}}
        @if (session('error'))
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        <div class="bg-white shadow rounded-xl overflow-hidden">

            <form action="{{ route('asset.update', $asset->id) }}"
                method="POST"
                enctype="multipart/form-data">

                @csrf
                @method('PUT')

                <div class="grid gap-6 md:grid-cols-2 p-6">

                    {{-- Asset Details --}}
                    <div class="bg-slate-50 rounded-3xl border border-slate-200 p-6">
                        <h2 class="text-xl font-semibold text-slate-900 mb-4">
                            Asset Details
                        </h2>

                        <div class="space-y-5">

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">
                                    Asset Code
                                </label>

                                <input type="text"
                                    name="asset_code"
                                    value="{{ old('asset_code', $asset->asset_code) }}"
                                    placeholder="Asset code"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3">

                                @error('asset_code')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">
                                    Asset Name
                                </label>

                                <input type="text"
                                    name="asset_name"
                                    value="{{ old('asset_name', $asset->asset_name) }}"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3">

                                @error('asset_name')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">
                                    Category
                                </label>

                                <select name="asset_cat_id"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3">

                                    <option value="">Select Category</option>

                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}"
                                            @selected(old('asset_cat_id', $asset->asset_cat_id) == $category->id)>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>

                                @error('asset_cat_id')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">
                                    Status
                                </label>

                                <select name="status"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3">

                                    @foreach (['Available', 'Occupied', 'Maintenance', 'Reserved'] as $status)
                                        <option value="{{ $status }}"
                                            @selected(old('status', $asset->status) === $status)>
                                            {{ $status }}
                                        </option>
                                    @endforeach
                                </select>

                                @error('status')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>

                        </div>
                    </div>

                    {{-- Location & Notes --}}
                    <div class="bg-slate-50 rounded-3xl border border-slate-200 p-6">
                        <h2 class="text-xl font-semibold text-slate-900 mb-4">
                            Location & Notes
                        </h2>

                        <div class="space-y-5">

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">
                                    Wilayah
                                </label>

                                {{-- A disabled select is not submitted, so staff send the hidden input instead.
                                     The controller also overrides wilayah_id for staff. --}}
                                <select name="wilayah_id"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3"
                                    @disabled(auth()->user()->isStaff())>

                                    @foreach ($wilayah as $item)
                                        <option value="{{ $item->id }}"
                                            @selected(old('wilayah_id', $asset->wilayah_id) == $item->id)>
                                            {{ $item->nama }}
                                        </option>
                                    @endforeach
                                </select>

                                @if (auth()->user()->isStaff())
                                    <input type="hidden"
                                        name="wilayah_id"
                                        value="{{ auth()->user()->wilayah_id }}">
                                @endif

                                @error('wilayah_id')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">
                                    Address
                                </label>

                                <textarea name="address" rows="3"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3">{{ old('address', $asset->address) }}</textarea>

                                @error('address')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="grid gap-5 md:grid-cols-2">
                                <div>
                                    <label class="block mb-2 text-sm font-medium text-slate-700">
                                        Latitude
                                    </label>

                                    <input type="text" name="latitude" inputmode="decimal"
                                        value="{{ old('latitude', $asset->latitude) }}"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3">

                                    @error('latitude')
                                        <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block mb-2 text-sm font-medium text-slate-700">
                                        Longitude
                                    </label>

                                    <input type="text" name="longitude" inputmode="decimal"
                                        value="{{ old('longitude', $asset->longitude) }}"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3">

                                    @error('longitude')
                                        <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">
                                    Purchase Date
                                </label>

                                <input type="date" name="purchase_date"
                                    value="{{ old('purchase_date', $asset->purchase_date ? \Illuminate\Support\Carbon::parse($asset->purchase_date)->format('Y-m-d') : '') }}"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3">

                                @error('purchase_date')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">
                                    Acquisition Value
                                </label>

                                <div class="flex">
                                    <span class="inline-flex items-center rounded-l-xl border border-r-0 border-slate-300 bg-slate-100 px-4 text-slate-700">
                                        Rp
                                    </span>
                                    <input type="text" inputmode="numeric" id="acquisition_value" name="acquisition_value"
                                        value="{{ old('acquisition_value', $asset->acquisition_value) }}"
                                        class="w-full rounded-r-xl border border-slate-300 bg-white px-4 py-3">
                                </div>

                                @error('acquisition_value')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">
                                    Notes
                                </label>

                                <textarea name="notes" rows="4"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3">{{ old('notes', $asset->notes) }}</textarea>

                                @error('notes')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>

                        </div>
                    </div>

                    {{-- Asset Photos --}}
                    <div class="bg-slate-50 rounded-3xl border border-slate-200 p-6 md:col-span-2">
                        <h2 class="text-xl font-semibold text-slate-900 mb-4">
                            Asset Photos
                        </h2>

                        @if ($asset->photos->isNotEmpty())
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                                @foreach ($asset->photos as $photo)
                                    <div class="rounded-xl border border-slate-200 bg-white p-3">
                                        {{-- $photo->url is a temporary signed URL (works on a private bucket).
                                             Storage::disk('s3')->url() is a plain URL and returns 403 on private buckets. --}}
                                        <img
                                            src="{{ $photo->url }}"
                                            alt="{{ $photo->original_name }}"
                                            loading="lazy"
                                            class="w-full h-40 object-cover rounded-lg"
                                        >

                                        <p class="text-sm text-slate-700 mt-2 break-words">
                                            {{ $photo->original_name }}
                                        </p>

                                        @if ($photo->is_primary)
                                            <span class="inline-block mt-1 text-xs bg-blue-100 text-blue-700 px-2 py-1 rounded">
                                                Primary Photo
                                            </span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-slate-500 mb-6">
                                No photos have been uploaded for this asset yet.
                            </p>
                        @endif

                        <div>
                            <label class="block mb-2 text-sm font-medium text-slate-700">
                                Add More Photos
                            </label>

                            <input type="file"
                                name="photos[]"
                                accept="image/jpeg,image/png,image/webp"
                                multiple
                                @disabled($remainingSlots === 0)
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 disabled:opacity-50 disabled:cursor-not-allowed">

                            <p class="text-xs text-slate-500 mt-2">
                                JPG, JPEG, PNG, or WEBP. Maximum 5 MB per photo.
                                @if ($remainingSlots > 0)
                                    You can add {{ $remainingSlots }} more
                                    {{ \Illuminate\Support\Str::plural('photo', $remainingSlots) }}
                                    (maximum {{ $maxPhotos }} per asset).
                                    Leave empty to keep existing photos.
                                @else
                                    This asset already has the maximum of {{ $maxPhotos }} photos.
                                @endif
                            </p>

                            @error('photos')
                                <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                            @enderror

                            @error('photos.*')
                                <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                </div>

                <div class="border-t border-slate-200 bg-slate-50 px-6 py-5 flex flex-col gap-3 md:flex-row md:justify-end md:items-center">
                    <a href="{{ route('asset.index') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Cancel
                    </a>

                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-3 text-sm font-medium text-white hover:bg-blue-700">
                        Update Asset
                    </button>
                </div>

            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const acquisitionValue = document.getElementById('acquisition_value');

            if (! acquisitionValue) return;

            const formatRupiah = () => {
                const value = acquisitionValue.value.replace(/\D/g, '');
                acquisitionValue.value = value ? Number(value).toLocaleString('id-ID') : '';
            };

            acquisitionValue.addEventListener('input', formatRupiah);
            formatRupiah();
        });
    </script>
@endpush
