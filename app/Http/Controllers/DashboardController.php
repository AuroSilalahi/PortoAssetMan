<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Tenant;
use App\Models\Wilayah;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        Rental::syncStatuses();

        /*
        |--------------------------------------------------------------------------
        | Filter Wilayah
        |--------------------------------------------------------------------------
        */

        $wilayahId = $request->wilayah_id;

        $wilayahs = Wilayah::orderBy('nama')->get();

        /*
        |--------------------------------------------------------------------------
        | Asset Query
        |--------------------------------------------------------------------------
        */

        $assetQuery = Asset::query();

        if ($wilayahId) {

            $assetQuery->where('wilayah_id', $wilayahId);

        }

        /*
        |--------------------------------------------------------------------------
        | Cards
        |--------------------------------------------------------------------------
        */

        $totalAsset = (clone $assetQuery)->count();

        $availableAsset = (clone $assetQuery)
            ->where('status', 'Available')
            ->count();

        $occupiedAsset = (clone $assetQuery)
            ->where('status', 'Occupied')
            ->count();

        $maintenanceAsset = (clone $assetQuery)
            ->where('status', 'Maintenance')
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Tenant Count
        |--------------------------------------------------------------------------
        */

        $tenantQuery = Tenant::query();

        if ($wilayahId) {

            $tenantQuery->whereHas('rentals.asset', function ($query) use ($wilayahId) {

                $query->where('wilayah_id', $wilayahId);

            });

        }

        $totalTenant = $tenantQuery
            ->distinct()
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Active Rental
        |--------------------------------------------------------------------------
        */

        $rentalQuery = Rental::query();

        if ($wilayahId) {

            $rentalQuery->whereHas('asset', function ($query) use ($wilayahId) {

                $query->where('wilayah_id', $wilayahId);

            });

        }

        $activeRental = (clone $rentalQuery)
            ->where('status', 'Active')
            ->count();

        $paymentQuery = Payment::query()
            ->whereHas('rental', function ($query) use ($wilayahId) {
                if ($wilayahId) {
                    $query->whereHas('asset', function ($assetQuery) use ($wilayahId) {
                        $assetQuery->where('wilayah_id', $wilayahId);
                    });
                }
            });

        $overduePaymentCount = (clone $paymentQuery)
            ->where('status', 'Overdue')
            ->count();

        $totalRevenue = (clone $paymentQuery)
            ->where('status', 'Paid')
            ->sum('paid_amount');

        $pendingRentalCount = (clone $rentalQuery)
            ->where('status', 'Pending')
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Table : Asset Summary by Wilayah
        |--------------------------------------------------------------------------
        */

        $summary = Wilayah::withCount('assets')
            ->withCount([
                'assets as occupied_assets_count' => function ($query) {

                    $query->where('status', 'Occupied');

                },

                'assets as available_assets_count' => function ($query) {

                    $query->where('status', 'Available');

                },
            ])
            ->when($wilayahId, fn ($query) => $query->where('id', $wilayahId))
            ->get()
            ->map(function ($wilayah) {

                $tenantCount = Tenant::whereHas(
                    'rentals.asset',
                    function ($query) use ($wilayah) {

                        $query->where(
                            'wilayah_id',
                            $wilayah->id
                        );

                    }
                )->distinct()->count();

                $overdueCount = Payment::query()
                    ->whereHas('rental.asset', function ($query) use ($wilayah) {
                        $query->where('wilayah_id', $wilayah->id);
                    })
                    ->where('status', 'Overdue')
                    ->count();

                return [

                    'id' => $wilayah->id,

                    'nama' => $wilayah->nama,

                    'asset' => $wilayah->assets_count,

                    'occupied' => $wilayah->occupied_assets_count,

                    'available' => $wilayah->available_assets_count,

                    'tenant' => $tenantCount,

                    'overdue' => $overdueCount,

                ];

            });

        $selectedWilayahName = $wilayahId
            ? $wilayahs->firstWhere('id', $wilayahId)?->nama
            : null;

        return view('dashboard', [

            'wilayahs' => $wilayahs,

            'selectedWilayah' => $wilayahId,

            'totalAsset' => $totalAsset,

            'availableAsset' => $availableAsset,

            'occupiedAsset' => $occupiedAsset,

            'maintenanceAsset' => $maintenanceAsset,

            'totalTenant' => $totalTenant,

            'activeRental' => $activeRental,
            'overduePaymentCount' => $overduePaymentCount,
            'pendingRentalCount' => $pendingRentalCount,
            'totalRevenue' => $totalRevenue,
            'selectedWilayahName' => $selectedWilayahName,
            'summary' => $summary,

        ]);
    }
}
