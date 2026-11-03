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
        $user = $request->user();

        if ($user->isStaff() && ! $user->wilayah_id) {
            abort(403, 'Staff accounts must be assigned to a region.');
        }

        $wilayahId = $user->isStaff() ? $user->wilayah_id : $request->wilayah_id;

        $wilayahs = Wilayah::query()
            ->when($user->isStaff(), fn ($q) => $q->whereKey($user->wilayah_id))
            ->orderBy('nama')
            ->get();

        // ── Assets ────────────────────────────────────────────────────────────
        $assetQuery = Asset::query()->when($wilayahId, fn ($q) => $q->where('wilayah_id', $wilayahId));

        $totalAsset       = (clone $assetQuery)->count();
        $availableAsset   = (clone $assetQuery)->where('status', 'Available')->count();
        $occupiedAsset    = (clone $assetQuery)->where('status', 'Occupied')->count();
        $maintenanceAsset = (clone $assetQuery)->where('status', 'Maintenance')->count();
        $occupancyRate    = $totalAsset > 0 ? round(($occupiedAsset / $totalAsset) * 100) : 0;

        // ── Tenants ───────────────────────────────────────────────────────────
        $tenantQuery = Tenant::query()
            ->when($wilayahId, fn ($q) => $q->whereHas('rentals.asset', fn ($a) => $a->where('wilayah_id', $wilayahId)));

        $totalTenant = $tenantQuery->distinct()->count();

        // ── Rentals ───────────────────────────────────────────────────────────
        $rentalQuery = Rental::query()
            ->when($wilayahId, fn ($q) => $q->whereHas('asset', fn ($a) => $a->where('wilayah_id', $wilayahId)));

        $activeRental       = (clone $rentalQuery)->where('status', 'Active')->count();
        $pendingRentalCount = (clone $rentalQuery)->where('status', 'Pending')->count();

        // ── Payments ──────────────────────────────────────────────────────────
        $paymentQuery = Payment::query()->whereHas('rental', function ($q) use ($wilayahId) {
            if ($wilayahId) {
                $q->whereHas('asset', fn ($a) => $a->where('wilayah_id', $wilayahId));
            }
        });

        $overduePaymentCount = (clone $paymentQuery)->where('status', 'Overdue')->count();
        $totalRevenue        = (clone $paymentQuery)->where('status', 'Paid')->sum('paid_amount');
        $pendingRevenue      = (clone $paymentQuery)->whereIn('status', ['Unpaid', 'Partial', 'Overdue'])->sum('remaining_amount');

        // ── Upcoming lease expirations (next 30 days) ─────────────────────────
        $upcomingExpirations = (clone $rentalQuery)
            ->where('status', 'Active')
            ->whereBetween('end_date', [now()->toDateString(), now()->addDays(30)->toDateString()])
            ->with(['tenant', 'asset'])
            ->orderBy('end_date')
            ->limit(5)
            ->get();

        // ── Recent payment activity ───────────────────────────────────────────
        $recentPayments = (clone $paymentQuery)
            ->whereIn('status', ['Paid', 'Overdue', 'Partial'])
            ->with(['rental.tenant', 'rental.asset'])
            ->orderByDesc('updated_at')
            ->limit(7)
            ->get();

        // ── Summary table by wilayah ──────────────────────────────────────────
        $summary = Wilayah::withCount('assets')
            ->withCount([
                'assets as occupied_assets_count'  => fn ($q) => $q->where('status', 'Occupied'),
                'assets as available_assets_count' => fn ($q) => $q->where('status', 'Available'),
            ])
            ->when($wilayahId, fn ($q) => $q->where('id', $wilayahId))
            ->get()
            ->map(function ($wilayah) {
                $tenantCount = Tenant::whereHas(
                    'rentals.asset',
                    fn ($q) => $q->where('wilayah_id', $wilayah->id)
                )->distinct()->count();

                $overdueCount = Payment::query()
                    ->whereHas('rental.asset', fn ($q) => $q->where('wilayah_id', $wilayah->id))
                    ->where('status', 'Overdue')
                    ->count();

                return [
                    'id'        => $wilayah->id,
                    'nama'      => $wilayah->nama,
                    'asset'     => $wilayah->assets_count,
                    'occupied'  => $wilayah->occupied_assets_count,
                    'available' => $wilayah->available_assets_count,
                    'tenant'    => $tenantCount,
                    'overdue'   => $overdueCount,
                ];
            });

        $selectedWilayahName = $wilayahId
            ? $wilayahs->firstWhere('id', $wilayahId)?->nama
            : null;

        return view('dashboard', [
            'wilayahs'            => $wilayahs,
            'selectedWilayah'     => $wilayahId,
            'totalAsset'          => $totalAsset,
            'availableAsset'      => $availableAsset,
            'occupiedAsset'       => $occupiedAsset,
            'maintenanceAsset'    => $maintenanceAsset,
            'occupancyRate'       => $occupancyRate,
            'totalTenant'         => $totalTenant,
            'activeRental'        => $activeRental,
            'overduePaymentCount' => $overduePaymentCount,
            'pendingRentalCount'  => $pendingRentalCount,
            'totalRevenue'        => $totalRevenue,
            'pendingRevenue'      => $pendingRevenue,
            'selectedWilayahName' => $selectedWilayahName,
            'summary'             => $summary,
            'upcomingExpirations' => $upcomingExpirations,
            'recentPayments'      => $recentPayments,
        ]);
    }
}
