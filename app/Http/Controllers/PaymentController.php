<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PaymentTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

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

    public function show(Request $request, Payment $payment)
    {
        $this->ensureAccessible($request, $payment);

        $payment->load(['rental.tenant', 'rental.asset', 'transactions.receiver']);

        if ($payment->status !== 'Paid') {
            $payment->refreshOverdueStatus(false);
        }

        $quote = $payment->quote(Carbon::today());
        $lastPaidOn = $payment->transactions->pluck('paid_on')->map->toDateString()->max();
        $canRecord = ! in_array($payment->status, ['Paid', 'Cancelled'], true) && $quote['remaining'] > 0;

        return view('payment.show', compact('payment', 'quote', 'lastPaidOn', 'canRecord'));
    }

    public function quote(Request $request, Payment $payment)
    {
        $this->ensureAccessible($request, $payment);

        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:'.Carbon::today()->toDateString()],
        ]);

        $payment->load('rental');

        return response()->json(
            $payment->quote(Carbon::parse($data['date']))
            + ['last_paid_on' => $payment->transactions()->max('paid_on')]
        );
    }

    public function storeTransaction(Request $request, Payment $payment)
    {
        $this->ensureAccessible($request, $payment);

        $data = $request->validate([
            'paid_on' => ['required', 'date', 'before_or_equal:'.Carbon::today()->toDateString()],
            'amount' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', Rule::in(['Cash', 'Transfer', 'QRIS', 'Virtual Account'])],
            'payment_proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $proofPath = null;

        if ($request->hasFile('payment_proof')) {
            try {
                $proofPath = PaymentTransaction::storeProof($payment->id, $request->file('payment_proof'));
            } catch (\Throwable $e) {
                Log::error('Payment proof upload failed', [
                    'payment_id' => $payment->id,
                    'message' => $e->getMessage(),
                    'exception' => $e,
                ]);

                return back()
                    ->withInput()
                    ->withErrors(['payment_proof' => 'The proof could not be uploaded, so the payment was not saved. Please try again.']);
            }
        }

        try {
            $payment->recordPayment(
                (float) $data['amount'],
                Carbon::parse($data['paid_on']),
                $data['payment_method'],
                $proofPath,
                $request->user()->id,
                $data['note'] ?? null,
            );
        } catch (\Throwable $e) {
            PaymentTransaction::discardProof($proofPath);

            throw $e;
        }

        return redirect()
            ->route('payment.show', $payment)
            ->with('success', 'Payment recorded successfully.');
    }

    public function proof(Request $request, Payment $payment, PaymentTransaction $transaction)
    {
        $this->ensureAccessible($request, $payment);

        abort_unless(
            (int) $transaction->payment_id === (int) $payment->id && filled($transaction->payment_proof),
            404
        );

        $disk = Storage::disk(PaymentTransaction::diskFor($transaction->payment_proof));

        abort_unless($disk->exists($transaction->payment_proof), 404);

        return $disk->response($transaction->payment_proof);
    }

    private function ensureAccessible(Request $request, Payment $payment): void
    {
        $user = $request->user();

        if ($user->isStaff() && ! Payment::query()->visibleTo($user)->whereKey($payment->id)->exists()) {
            abort(403);
        }
    }
}
