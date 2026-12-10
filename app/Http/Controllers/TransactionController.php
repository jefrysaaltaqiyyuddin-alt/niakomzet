<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $search = $request->string('search')->toString();
        $date = $request->string('date')->toString();
        $paymentMethod = $request->string('payment_method')->toString();
        $status = $request->string('status')->toString();
        $cashierId = $request->input('user_id');
        $minAmount = $request->input('min_amount');
        $maxAmount = $request->input('max_amount');

        $transactions = Transaction::with(['user:id,name', 'items.product:id,name'])
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->when($user->isAdmin() && $cashierId, fn ($q) => $q->where('user_id', $cashierId))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('invoice_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhereHas('items.product', fn ($p) => $p->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($date !== '', fn ($q) => $q->whereDate('created_at', $date))
            ->when($paymentMethod !== '', fn ($q) => $q->where('payment_method', $paymentMethod))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($minAmount !== null && $minAmount !== '', fn ($q) => $q->where('total_amount', '>=', (int) $minAmount))
            ->when($maxAmount !== null && $maxAmount !== '', fn ($q) => $q->where('total_amount', '<=', (int) $maxAmount))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Transactions/Index', [
            'transactions' => $transactions,
            'cashiers' => $user->isAdmin() ? User::orderBy('name')->get(['id', 'name']) : [],
            'filters' => [
                'search' => $search,
                'date' => $date,
                'payment_method' => $paymentMethod,
                'status' => $status,
                'user_id' => $cashierId,
                'min_amount' => $minAmount,
                'max_amount' => $maxAmount,
            ],
        ]);
    }

    public function show(Request $request, Transaction $transaction): Response
    {
        $user = $request->user();
        if (! $user->isAdmin() && $transaction->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki hak akses ke detail transaksi ini.');
        }

        $transaction->load([
            'user:id,name',
            'customer:id,name,phone',
            'refundRequester:id,name',
            'refundReviewer:id,name',
            'items.product:id,name,unit,sku',
        ]);

        return Inertia::render('Transactions/Show', [
            'transaction' => $transaction,
        ]);
    }

    public function requestRefund(Request $request, Transaction $transaction): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && $transaction->user_id !== $user->id) {
            abort(403, 'Anda tidak berhak mengajukan pembatalan transaksi ini.');
        }

        $validated = $request->validate([
            'refund_reason' => ['required', 'string', 'max:500'],
        ], [
            'refund_reason.required' => 'Alasan pembatalan/refund wajib diisi.',
        ]);

        if ($transaction->status !== Transaction::STATUS_COMPLETED) {
            return back()->with('error', 'Transaksi ini sudah diajukan atau sudah diproses refund.');
        }

        $transaction->update([
            'status' => Transaction::STATUS_REFUND_REQUESTED,
            'refund_reason' => trim($validated['refund_reason']),
            'refund_requested_by' => $user->id,
            'refund_requested_at' => now(),
        ]);

        ActivityLog::record(
            action: 'transaction.refund_requested',
            description: "Mengajukan refund transaksi {$transaction->invoice_number}",
            userId: $user->id,
            subject: $transaction,
            properties: ['reason' => $transaction->refund_reason]
        );

        return back()->with('success', 'Pengajuan pembatalan/refund berhasil dikirim ke Pemilik Toko.');
    }

    public function approveRefund(Request $request, Transaction $transaction): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Pemilik Toko yang dapat menyetujui refund.');
        }

        $validated = $request->validate([
            'refund_review_notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $transaction, $validated) {
            /** @var Transaction $lockedTx */
            $lockedTx = Transaction::with('items')
                ->where('id', $transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTx->status !== Transaction::STATUS_REFUND_REQUESTED) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya transaksi berstatus menunggu persetujuan refund yang dapat disetujui.',
                ]);
            }

            foreach ($lockedTx->items as $item) {
                /** @var Product|null $product */
                $product = Product::where('id', $item->product_id)->lockForUpdate()->first();
                if ($product) {
                    $stockBefore = $product->stock;
                    $product->increment('stock', $item->quantity);
                    $stockAfter = $stockBefore + $item->quantity;

                    StockMovement::record(
                        product: $product,
                        type: StockMovement::TYPE_RETURN,
                        quantity: $item->quantity,
                        stockBefore: $stockBefore,
                        stockAfter: $stockAfter,
                        userId: $request->user()->id,
                        notes: "Pengembalian stok refund {$lockedTx->invoice_number}",
                        referenceType: Transaction::class,
                        referenceId: $lockedTx->id
                    );
                }
            }

            $lockedTx->update([
                'status' => Transaction::STATUS_REFUNDED,
                'refund_reviewed_by' => $request->user()->id,
                'refund_reviewed_at' => now(),
                'refund_review_notes' => isset($validated['refund_review_notes']) ? trim((string) $validated['refund_review_notes']) : null,
            ]);

            ActivityLog::record(
                action: 'transaction.refund_approved',
                description: "Menyetujui refund transaksi {$lockedTx->invoice_number} & mengembalikan stok",
                userId: $request->user()->id,
                subject: $lockedTx
            );
        });

        return back()->with('success', "Refund transaksi {$transaction->invoice_number} disetujui dan stok telah dikembalikan.");
    }

    public function rejectRefund(Request $request, Transaction $transaction): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Pemilik Toko yang dapat menolak refund.');
        }

        $validated = $request->validate([
            'refund_review_notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($transaction->status !== Transaction::STATUS_REFUND_REQUESTED) {
            return back()->with('error', 'Status transaksi tidak valid untuk penolakan refund.');
        }

        $transaction->update([
            'status' => Transaction::STATUS_REFUND_REJECTED,
            'refund_reviewed_by' => $request->user()->id,
            'refund_reviewed_at' => now(),
            'refund_review_notes' => isset($validated['refund_review_notes']) ? trim((string) $validated['refund_review_notes']) : null,
        ]);

        ActivityLog::record(
            action: 'transaction.refund_rejected',
            description: "Menolak pengajuan refund transaksi {$transaction->invoice_number}",
            userId: $request->user()->id,
            subject: $transaction
        );

        return back()->with('success', "Pengajuan refund transaksi {$transaction->invoice_number} ditolak.");
    }
}
