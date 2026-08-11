@extends('layouts.app')

@section('content')

    <div class="container mx-auto px-6 py-6">

        <x-page-header title="Asset Management" description="Manage company assets.">
            <a href="{{ route('asset.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg">
                + New Asset
            </a>

        </x-page-header>

        @if(session('success'))
            <div class="bg-green-100 text-green-700 p-4 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white shadow rounded p-4 mb-4">

            <form method="GET">

                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search asset..."
                    class="w-full border rounded px-3 py-2">

            </form>

        </div>

        <div class="bg-white shadow rounded overflow-hidden">

            <table class="w-full">

                <thead class="bg-gray-100">

                    <tr>

                        <th class="p-3 text-left">Code</th>
                        <th class="p-3 text-left">Name</th>
                        <th class="p-3 text-left">Wilayah</th>
                        <th class="p-3 text-left">Status</th>
                        <th class="p-3 text-left">Action</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($assets as $asset)

                        <tr class="border-t">

                            <td class="p-3">
                                {{ $asset->asset_code }}
                            </td>

                            <td class="p-3">
                                {{ $asset->asset_name }}
                            </td>

                            <td class="p-3">
                                {{ $asset->wilayah?->nama }}
                            </td>

                            <td class="p-3">
                                {{ $asset->status }}
                            </td>

                            <td class="p-3 space-x-3">

                                <a href="{{ route('asset.show', $asset) }}" class="text-green-600">
                                    View
                                </a>

                                <a href="{{ route('asset.edit', $asset) }}" class="text-blue-600">
                                    Edit
                                </a>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="5" class="p-6 text-center text-gray-500">
                                No assets found.
                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="mt-4">

            {{ $assets->links() }}

        </div>

    </div>

@endsection