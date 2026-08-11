<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::query()->with(['rental.tenant', 'rental.asset']);

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('invoice_number', 'like', '%'.$request->search.'%')
                    ->orWhereHas('rental.tenant', function ($tenantQuery) use ($request) {
                        $tenantQuery->where('name', 'like', '%'.$request->search.'%');
                    })
                    ->orWhereHas('rental.asset', function ($assetQuery) use ($request) {
                        $assetQuery->where('asset_name', 'like', '%'.$request->search.'%');
                    });
            });
        }

        $payments = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('payment.index', compact('payments'));
    }

    public function show(Payment $payment)
    {
        $payment->load(['rental.tenant', 'rental.asset']);

        return view('payment.show', compact('payment'));
    }

    public function update(Request $request, Payment $payment)
    {
        $data = $request->validate([
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'payment_date' => ['nullable', 'date'],
            'payment_method' => ['nullable', 'in:Cash,Transfer,QRIS,Virtual Account'],
        ]);

        $payment->fill($data);
        $payment->refreshOverdueStatus();

        return redirect()->route('payment.show', $payment)->with('success', 'Payment updated successfully.');
    }
}
