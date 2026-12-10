<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $status = $request->string('status')->toString();

        $purchases = Purchase::with(['supplier:id,name', 'user:id,name'])
            ->withCount('items')
            ->when($search !== '', function ($q) use ($search) {
                $q->where('purchase_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$search}%"));
            })
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Purchases/Index', [
            'purchases' => $purchases,
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'products' => Product::orderBy('name')->get(['id', 'name', 'sku', 'unit', 'cost_price', 'stock']),
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function show(Purchase $purchase): Response
    {
        $purchase->load(['supplier', 'user:id,name', 'items.product:id,name,sku,unit']);

        return Inertia::render('Purchases/Show', [
            'purchase' => $purchase,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'purchase_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'confirm_now' => ['sometimes', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.cost_price' => ['required', 'integer', 'min:0'],
        ]);

        $purchase = DB::transaction(function () use ($validated, $request) {
            $prefix = 'PO-'.now()->format('Ymd').'-';
            $lastToday = Purchase::where('purchase_number', 'like', $prefix.'%')
                ->lockForUpdate()
                ->orderByDesc('purchase_number')
                ->first();
            $nextSeq = $lastToday
                ? ((int) substr($lastToday->purchase_number, strrpos($lastToday->purchase_number, '-') + 1)) + 1
                : 1;
            $purchaseNumber = $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            while (Purchase::where('purchase_number', $purchaseNumber)->exists()) {
                $nextSeq++;
                $purchaseNumber = $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            }

            $totalAmount = 0;
            $lines = [];
            foreach ($validated['items'] as $item) {
                $qty = (int) $item['quantity'];
                $cost = (int) $item['cost_price'];
                $subtotal = $qty * $cost;
                $totalAmount += $subtotal;
                $lines[] = [
                    'product_id' => (int) $item['product_id'],
                    'quantity' => $qty,
                    'cost_price' => $cost,
                    'subtotal' => $subtotal,
                ];
            }

            $purchase = Purchase::create([
                'purchase_number' => $purchaseNumber,
                'supplier_id' => $validated['supplier_id'],
                'user_id' => $request->user()->id,
                'purchase_date' => $validated['purchase_date'],
                'status' => Purchase::STATUS_DRAFT,
                'total_amount' => $totalAmount,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    ...$line,
                ]);
            }

            if (! empty($validated['confirm_now'])) {
                $this->applyPurchaseConfirmation($purchase, $request->user()->id);
            }

            return $purchase;
        });

        return redirect()->route('purchases.index')
            ->with('success', "Pembelian {$purchase->purchase_number} berhasil disimpan.");
    }

    public function confirm(Request $request, Purchase $purchase): RedirectResponse
    {
        if ($purchase->status !== Purchase::STATUS_DRAFT) {
            return redirect()->back()->with('error', 'Pembelian ini sudah diproses sebelumnya.');
        }

        DB::transaction(function () use ($purchase, $request) {
            $lockedPurchase = Purchase::where('id', $purchase->id)->lockForUpdate()->firstOrFail();
            if ($lockedPurchase->status !== Purchase::STATUS_DRAFT) {
                return;
            }
            $this->applyPurchaseConfirmation($lockedPurchase, $request->user()->id);
        });

        return redirect()->back()->with('success', "Pembelian {$purchase->purchase_number} dikonfirmasi dan stok diperbarui.");
    }

    public function cancel(Purchase $purchase): RedirectResponse
    {
        if ($purchase->status !== Purchase::STATUS_DRAFT) {
            return redirect()->back()->with('error', 'Hanya pembelian berstatus draft yang dapat dibatalkan.');
        }

        $purchase->update(['status' => Purchase::STATUS_CANCELLED]);

        return redirect()->back()->with('success', "Pembelian {$purchase->purchase_number} dibatalkan.");
    }

    private function applyPurchaseConfirmation(Purchase $purchase, int $userId): void
    {
        $items = $purchase->items()->orderBy('product_id')->get();

        foreach ($items as $item) {
            /** @var Product $product */
            $product = Product::where('id', $item->product_id)->lockForUpdate()->firstOrFail();
            $stockBefore = $product->stock;
            $stockAfter = $stockBefore + $item->quantity;

            $product->update([
                'stock' => $stockAfter,
                'cost_price' => $item->cost_price,
            ]);

            StockMovement::record(
                product: $product,
                type: StockMovement::TYPE_PURCHASE,
                quantity: $item->quantity,
                stockBefore: $stockBefore,
                stockAfter: $stockAfter,
                userId: $userId,
                notes: "Pembelian {$purchase->purchase_number}",
                referenceType: Purchase::class,
                referenceId: $purchase->id
            );
        }

        $purchase->update([
            'status' => Purchase::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);
    }
}
