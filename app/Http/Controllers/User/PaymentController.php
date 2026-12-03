<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {}

    /**
     * Create a Midtrans Snap transaction for an invoice owned by the user.
     */
    public function create(Request $request, Invoice $invoice): JsonResponse
    {
        $invoice = Invoice::with('invoiceItems')
            ->whereHas('property', fn ($query) => $query->where('user_id', $request->user()->id))
            ->findOrFail($invoice->id);

        try {
            $transaction = $this->paymentService->createTransaction($invoice, $request->user());
        } catch (RuntimeException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        $snapToken = $this->paymentService->snapTokenFor($transaction);

        if ($snapToken === null) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat transaksi pembayaran. Silakan coba lagi.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'snap_token' => $snapToken,
        ]);
    }

    /**
     * Create a single Midtrans Snap transaction covering every unpaid invoice
     * owned by the authenticated user. The invoice set and gross amount are
     * always resolved server-side; nothing from the request is trusted.
     */
    public function createBulk(Request $request): JsonResponse
    {
        try {
            $transaction = $this->paymentService->createBulkTransaction($request->user());
        } catch (RuntimeException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        if ($transaction === null) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada tagihan yang perlu dibayar.',
            ], 422);
        }

        $snapToken = $this->paymentService->snapTokenFor($transaction);

        if ($snapToken === null) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat transaksi pembayaran. Silakan coba lagi.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'snap_token' => $snapToken,
        ]);
    }

    /**
     * Payment history for the authenticated user.
     *
     * The query is scoped server-side: a user only sees individual transactions
     * whose invoice belongs to them and bulk transactions where every linked
     * invoice belongs to them. Nothing is filtered client-side.
     */
    public function history(Request $request): View
    {
        $transactions = PaymentTransaction::with(['invoice.property', 'invoices.property'])
            ->ownedBy($request->user())
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('user.payments.index', compact('transactions'));
    }

    /**
     * Detail of a payment transaction owned by the authenticated user.
     *
     * Ownership is part of the query, so an invalid id or another user's
     * transaction returns a safe 404 without leaking existence.
     */
    public function show(Request $request, int $paymentTransaction): View
    {
        $transaction = PaymentTransaction::with(['invoice.property', 'invoices.property', 'user'])
            ->ownedBy($request->user())
            ->findOrFail($paymentTransaction);

        return view('user.payments.show', compact('transaction'));
    }
}
