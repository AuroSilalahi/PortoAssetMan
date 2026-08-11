@extends('layouts.app')

@section('content')
    <div class="container mx-auto px-6 py-6">

        {{-- Header --}}
        <x-page-header title="Tenant Management" description="Manage registered tenants.">
            <a href="{{ route('rental.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg">
                + New Rental
            </a>
        </x-page-header>

        {{-- Success Alert --}}
        @if(session('success'))

            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-5">

                {{ session('success') }}

            </div>

        @endif

        {{-- Search --}}
        <div class="bg-white rounded-lg shadow p-4 mb-5">

            <form method="GET">

                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search tenant..."
                    class="w-full border rounded-lg px-4 py-2 focus:ring focus:ring-blue-200">

            </form>

        </div>

        {{-- Table --}}
        <div class="bg-white rounded-lg shadow overflow-hidden">

            <table class="min-w-full">

                <thead class="bg-gray-100">

                    <tr>

                        <th class="px-5 py-3 text-left">Code</th>
                        <th class="px-5 py-3 text-left">Name</th>
                        <th class="px-5 py-3 text-left">Phone</th>
                        <th class="px-5 py-3 text-left">Email</th>
                        <th class="px-5 py-3 text-center">Action</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($tenants as $tenant)

                        <tr class="border-t hover:bg-gray-50">

                            <td class="px-5 py-3">

                                {{ $tenant->tenant_code }}

                            </td>

                            <td class="px-5 py-3 font-medium">

                                {{ $tenant->name }}

                            </td>

                            <td class="px-5 py-3">

                                {{ $tenant->phone ?? '-' }}

                            </td>

                            <td class="px-5 py-3">

                                {{ $tenant->email ?? '-' }}

                            </td>

                            <td class="px-5 py-3">

                                <div class="flex justify-center gap-2">

                                    <a href="{{ route('tenant.show', $tenant) }}"
                                        class="bg-sky-500 hover:bg-sky-600 text-white px-3 py-1 rounded">

                                        View

                                    </a>

                                    <a href="{{ route('tenant.edit', $tenant) }}"
                                        class="bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-1 rounded">

                                        Edit

                                    </a>

                                    <form action="{{ route('tenant.destroy', $tenant) }}" method="POST"
                                        onsubmit="return confirm('Delete this tenant?')">

                                        @csrf
                                        @method('DELETE')

                                        <button class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded">

                                            Delete

                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="5" class="text-center py-8 text-gray-500">

                                No tenants found.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="mt-5">

            {{ $tenants->links() }}

        </div>

    </div>
@endsection