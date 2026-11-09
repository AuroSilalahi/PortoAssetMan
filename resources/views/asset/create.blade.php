@extends('layouts.app')

@section('content')

    <div class="container mx-auto px-6 py-6">

        <x-page-header title="Create Asset" description="Add a new asset with location, condition, and category details.">
            <a href="{{ route('asset.index') }}" class="bg-gray-200 hover:bg-gray-300 text-slate-700 px-4 py-2 rounded-lg">
                Back to Assets
            </a>
        </x-page-header>

        <div class="bg-white shadow rounded-xl overflow-hidden">

            <form action="{{ route('asset.store') }}" method="POST" enctype="multipart/form-data">

                @csrf

                <div class="grid gap-6 md:grid-cols-2 p-6">

                    <div class="bg-slate-50 rounded-3xl border border-slate-200 p-6">
                        <h2 class="text-xl font-semibold text-slate-900 mb-4">Asset Details</h2>

                        <div class="space-y-5">
                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">
                                    Asset Code
                                    <span class="ml-1 text-xs font-normal text-slate-400">(leave blank to auto-generate)</span>
                                </label>
                                <input type="text" name="asset_code" value="{{ old('asset_code') }}"
                                    placeholder="e.g. Kost#1 — auto-filled based on category"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">
                                @error('asset_code')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">Asset Name</label>
                                <input type="text" name="asset_name" value="{{ old('asset_name') }}"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">Category</label>
                                <select name="asset_cat_id"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">
                                    <option value="">Select Category</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" @selected(old('asset_cat_id') == $category->id)>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">Status</label>
                                <select name="status"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">
                                    <option value="Available" {{ old('status') === 'Available' ? 'selected' : '' }}>Available
                                    </option>
                                    <option value="Occupied" {{ old('status') === 'Occupied' ? 'selected' : '' }}>Occupied
                                    </option>
                                    <option value="Maintenance" {{ old('status') === 'Maintenance' ? 'selected' : '' }}>
                                        Maintenance</option>
                                    <option value="Reserved" {{ old('status') === 'Reserved' ? 'selected' : '' }}>Reserved
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="bg-slate-50 rounded-3xl border border-slate-200 p-6">
                        <h2 class="text-xl font-semibold text-slate-900 mb-4">Location & Notes</h2>

                        <div class="space-y-5">
                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">Wilayah</label>
                                <select name="wilayah_id"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">
                                    @foreach($wilayah as $item)
                                        <option value="{{ $item->id }}" @selected(old('wilayah_id') == $item->id)>
                                            {{ $item->nama }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">Address</label>
                                <textarea name="address" rows="3"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">{{ old('address') }}</textarea>
                            </div>

                            <div class="grid gap-5 md:grid-cols-2">
                                <div>
                                    <label class="block mb-2 text-sm font-medium text-slate-700">Latitude</label>
                                    <input type="text" name="latitude" value="{{ old('latitude') }}"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">
                                </div>

                                <div>
                                    <label class="block mb-2 text-sm font-medium text-slate-700">Longitude</label>
                                    <input type="text" name="longitude" value="{{ old('longitude') }}"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">
                                </div>
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">Purchase Date</label>
                                <input type="date" name="purchase_date" value="{{ old('purchase_date') }}"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">Acquisition Value</label>
                                <div class="flex">
                                    <span class="inline-flex items-center rounded-l-xl border border-r-0 border-slate-300 bg-slate-100 px-4 text-slate-700">
                                        Rp
                                    </span>
                                    <input type="text" inputmode="numeric" id="acquisition_value" name="acquisition_value"
                                        value="{{ old('acquisition_value') }}"
                                        class="w-full rounded-r-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">
                                </div>
                                @error('acquisition_value')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">Notes</label>
                                <textarea name="notes" rows="4"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="bg-slate-50 rounded-3xl border border-slate-200 p-6">
                        <h2 class="text-xl font-semibold text-slate-900 mb-4">Asset Photo</h2>

                        <div class="space-y-5">
                            <div>
                                <label class="block mb-2 text-sm font-medium text-slate-700">
                                    Upload Photo
                                </label>

                                <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple
                                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition">

                                <p class="text-xs text-slate-500 mt-2">
                                    JPG, JPEG, PNG, or WEBP. Maximum 5 MB.
                                </p>

                                @error('photo')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                                @error('photos.*')
                                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                </div>

                <div
                    class="border-t border-slate-200 bg-slate-50 px-6 py-5 flex flex-col gap-3 md:flex-row md:justify-end md:items-center">
                    <a href="{{ route('asset.index') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Cancel
                    </a>
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-3 text-sm font-medium text-white hover:bg-blue-700">
                        Save Asset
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
