<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::query()
            ->visibleTo($request->user())
            ->with(['rental.tenant', 'rental.asset']);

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
        $this->ensureAccessible($payment);

        $payment->load(['rental.tenant', 'rental.asset']);

        return view('payment.show', compact('payment'));
    }

    public function update(Request $request, Payment $payment)
    {
        $this->ensureAccessible($payment);

        $data = $request->validate([
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'payment_date' => ['nullable', 'date'],
            'payment_method' => ['nullable', 'in:Cash,Transfer,QRIS,Virtual Account'],
        ]);

        if ((float) $data['paid_amount'] > (float) $payment->invoice_amount) {
            throw ValidationException::withMessages([
                'paid_amount' => 'Paid amount cannot exceed the invoice amount. Penalties are calculated separately.',
            ]);
        }

        if ((float) $data['paid_amount'] > 0 && blank($data['payment_date'])) {
            throw ValidationException::withMessages([
                'payment_date' => 'A payment date is required when a payment amount is entered.',
            ]);
        }

        $payment->fill($data);
        $payment->refreshOverdueStatus();

        return redirect()->route('payment.show', $payment)->with('success', 'Payment updated successfully.');
    }

    private function ensureAccessible(Payment $payment): void
    {
        $user = request()->user();

        if ($user->isStaff() && ! Payment::query()->visibleTo($user)->whereKey($payment->id)->exists()) {
            abort(403);
        }
    }
}
