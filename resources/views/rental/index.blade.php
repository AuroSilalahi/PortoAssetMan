@extends('layouts.app')

@section('content')
    <div class="container mx-auto px-6 py-6">
        <x-page-header title="Rental Contracts" description="Manage active and historical rental contracts.">
            <a href="{{ route('rental.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg">
                + New Rental
            </a>
        </x-page-header>

        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-5">
                {{ session('error') }}
            </div>
        @endif

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-5">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white rounded-lg shadow p-4 mb-5">
            <form method="GET">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search contract, tenant or asset..."
                    class="w-full border rounded-lg px-4 py-2 focus:ring focus:ring-blue-200">
            </form>
        </div>

        <div class="bg-white rounded-lg shadow overflow-hidden">
            <table class="min-w-full">
                <thead class="bg-gray-100">
                <tr>
                    <th class="px-5 py-3 text-left">Contract</th>
                    <th class="px-5 py-3 text-left">Tenant</th>
                    <th class="px-5 py-3 text-left">Asset</th>
                    <th class="px-5 py-3 text-left">Status</th>
                    <th class="px-5 py-3 text-center">Action</th>
                </tr>
                </thead>
                <tbody>
                @forelse($rentals as $rental)
                    <tr class="border-t hover:bg-gray-50">
                        <td class="px-5 py-3">{{ $rental->contract_number }}</td>
                        <td class="px-5 py-3">{{ $rental->tenant?->name ?? '-' }}</td>
                        <td class="px-5 py-3">{{ $rental->asset?->asset_name ?? '-' }}</td>
                        <td class="px-5 py-3">{{ $rental->status }}</td>
                        <td class="px-5 py-3">
                            <div class="flex justify-center gap-2">
                                <a href="{{ route('rental.show', $rental) }}" class="bg-sky-500 hover:bg-sky-600 text-white px-3 py-1 rounded">View</a>
                                @if(in_array($rental->status, ['Pending', 'Active'], true))
                                <form action="{{ route('rental.destroy', $rental) }}" method="POST" onsubmit="return confirm('Cancel this contract? Money already received is kept.')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded">Cancel</button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-8 text-gray-500">No rental contracts found.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-5">
            {{ $rentals->links() }}
        </div>
    </div>
@endsection