@extends('layouts.app')

@section('content')

<div class="container mx-auto px-6 py-6">

    <div class="bg-white shadow rounded-lg">

        <div class="p-6 border-b">

            <h1 class="text-2xl font-bold">
                Create Asset
            </h1>

        </div>

        <form
            action="{{ route('asset.store') }}"
            method="POST"
        >

            @csrf

            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">

                <div>
                    <label>Asset Code</label>

                    <input
                        type="text"
                        name="asset_code"
                        value="{{ old('asset_code') }}"
                        class="w-full border rounded px-3 py-2"
                    >

                    @error('asset_code')
                        <small class="text-red-500">
                            {{ $message }}
                        </small>
                    @enderror
                </div>

                <div>
                    <label>Asset Name</label>

                    <input
                        type="text"
                        name="asset_name"
                        value="{{ old('asset_name') }}"
                        class="w-full border rounded px-3 py-2"
                    >
                </div>

                <div>
                    <label>Category</label>

                    <select
                        name="asset_cat_id"
                        class="w-full border rounded px-3 py-2"
                    >

                        <option value="">
                            Select Category
                        </option>

                        @foreach($categories as $category)

                            <option
                                value="{{ $category->id }}"
                            >
                                {{ $category->name }}
                            </option>

                        @endforeach

                    </select>
                </div>

                <div>
                    <label>Wilayah</label>

                    <select
                        name="wilayah_id"
                        class="w-full border rounded px-3 py-2"
                    >

                        @foreach($wilayah as $item)

                            <option
                                value="{{ $item->id }}"
                            >
                                {{ $item->name }}
                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="md:col-span-2">

                    <label>Address</label>

                    <textarea
                        name="address"
                        rows="3"
                        class="w-full border rounded px-3 py-2"
                    >{{ old('address') }}</textarea>

                </div>

                <div>

                    <label>Latitude</label>

                    <input
                        type="text"
                        name="latitude"
                        value="{{ old('latitude') }}"
                        class="w-full border rounded px-3 py-2"
                    >

                </div>

                <div>

                    <label>Longitude</label>

                    <input
                        type="text"
                        name="longitude"
                        value="{{ old('longitude') }}"
                        class="w-full border rounded px-3 py-2"
                    >

                </div>

                <div>

                    <label>Status</label>

                    <select
                        name="status"
                        class="w-full border rounded px-3 py-2"
                    >
                        <option>Available</option>
                        <option>Occupied</option>
                        <option>Maintenance</option>
                        <option>Reserved</option>
                    </select>

                </div>

                <div>

                    <label>Purchase Date</label>

                    <input
                        type="date"
                        name="purchase_date"
                        value="{{ old('purchase_date') }}"
                        class="w-full border rounded px-3 py-2"
                    >

                </div>

                <div>

                    <label>Acquisition Value</label>

                    <input
                        type="number"
                        step="0.01"
                        name="acquisition_value"
                        value="{{ old('acquisition_value') }}"
                        class="w-full border rounded px-3 py-2"
                    >

                </div>

                <div class="md:col-span-2">

                    <label>Notes</label>

                    <textarea
                        name="notes"
                        rows="4"
                        class="w-full border rounded px-3 py-2"
                    >{{ old('notes') }}</textarea>

                </div>

            </div>

            <div class="border-t p-6 flex justify-end gap-3">

                <a
                    href="{{ route('asset.index') }}"
                    class="border px-4 py-2 rounded"
                >
                    Cancel
                </a>

                <button
                    type="submit"
                    class="bg-blue-600 text-white px-5 py-2 rounded"
                >
                    Save Asset
                </button>

            </div>

        </form>

    </div>

</div>

@endsection
