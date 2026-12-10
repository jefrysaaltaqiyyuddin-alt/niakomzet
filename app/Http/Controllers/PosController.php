<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CashierShift;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PosController extends Controller
{
    public function index(): Response
    {
        $products = Product::with('category:id,name,slug')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $categories = Category::orderBy('name')->get(['id', 'name', 'slug']);
        $customers = Customer::orderBy('name')->get(['id', 'name', 'phone']);

        return Inertia::render('Pos/Index', [
            'products' => $products,
            'categories' => $categories,
            'customers' => $customers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'customer_name' => ['nullable', 'string', 'max:100'],
            'payment_method' => ['required', 'in:tunai,qris,transfer'],
            'discount_amount' => ['nullable', 'integer', 'min:0'],
            'paid_amount' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ], [
            'items.required' => 'Keranjang belanja tidak boleh kosong.',
            'items.min' => 'Minimal harus ada 1 barang dalam transaksi.',
            'payment_method.in' => 'Metode pembayaran harus Tunai, QRIS, atau Transfer Bank.',
            'discount_amount.min' => 'Diskon tidak boleh bernilai negatif.',
        ]);

        // Gabungkan kuantitas berdasarkan product_id agar item duplikat di keranjang
        // divalidasi terhadap total kebutuhan stoknya.
        $aggregatedQuantities = [];
        foreach ($validated['items'] as $line) {
            $productId = (int) $line['product_id'];
            $qty = (int) $line['quantity'];
            $aggregatedQuantities[$productId] = ($aggregatedQuantities[$productId] ?? 0) + $qty;
        }
        ksort($aggregatedQuantities);

        $transaction = DB::transaction(function () use ($validated, $aggregatedQuantities, $request) {
            $subtotalAmount = 0;
            $preparedItems = [];

            foreach ($aggregatedQuantities as $productId => $qty) {
                /** @var Product $product */
                $product = Product::where('id', $productId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => "Produk {$product->name} sudah tidak aktif.",
                    ]);
                }

                if ($product->stock < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$product->name} tidak mencukupi (tersedia: {$product->stock} {$product->unit}, diminta: {$qty} {$product->unit}).",
                    ]);
                }

                $subtotal = $product->selling_price * $qty;
                $subtotalAmount += $subtotal;

                $preparedItems[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'unit_price' => $product->selling_price,
                    'cost_price' => $product->cost_price,
                    'subtotal' => $subtotal,
                ];
            }

            $discountAmount = (int) ($validated['discount_amount'] ?? 0);
            if ($discountAmount > $subtotalAmount) {
                throw ValidationException::withMessages([
                    'discount_amount' => 'Diskon tidak boleh melebihi subtotal belanja.',
                ]);
            }

            $totalAmount = $subtotalAmount - $discountAmount;
            $paymentMethod = $validated['payment_method'];
            $paidAmount = $paymentMethod === 'tunai'
                ? (int) $validated['paid_amount']
                : $totalAmount;

            if ($paymentMethod === 'tunai' && $paidAmount < $totalAmount) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Nominal pembayaran kurang dari total belanja.',
                ]);
            }

            $todayPrefix = 'TRX-'.now()->format('Ymd').'-';
            $lastToday = Transaction::where('invoice_number', 'like', $todayPrefix.'%')
                ->lockForUpdate()
                ->orderByDesc('invoice_number')
                ->first();
            $nextSeq = $lastToday
                ? ((int) substr($lastToday->invoice_number, strrpos($lastToday->invoice_number, '-') + 1)) + 1
                : 1;

            $invoiceNumber = $todayPrefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            while (Transaction::where('invoice_number', $invoiceNumber)->exists()) {
                $nextSeq++;
                $invoiceNumber = $todayPrefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            }

            $activeShift = CashierShift::where('user_id', $request->user()->id)
                ->where('status', CashierShift::STATUS_OPEN)
                ->latest('opened_at')
                ->first();

            $customer = ! empty($validated['customer_id'])
                ? Customer::find($validated['customer_id'])
                : null;

            $transaction = Transaction::create([
                'invoice_number' => $invoiceNumber,
                'user_id' => $request->user()->id,
                'shift_id' => $activeShift?->id,
                'customer_id' => $customer?->id,
                'customer_name' => $customer?->name ?? (($validated['customer_name'] ?? null) ?: 'Pelanggan Umum'),
                'payment_method' => $paymentMethod,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'change_amount' => $paidAmount - $totalAmount,
                'notes' => ($validated['notes'] ?? null) ? trim((string) $validated['notes']) : null,
            ]);

            foreach ($preparedItems as $item) {
                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $item['product']->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'cost_price' => $item['cost_price'],
                    'subtotal' => $item['subtotal'],
                ]);

                $stockBefore = $item['product']->stock;
                $item['product']->decrement('stock', $item['quantity']);
                $stockAfter = $stockBefore - $item['quantity'];

                StockMovement::record(
                    product: $item['product'],
                    type: StockMovement::TYPE_SALE,
                    quantity: $item['quantity'],
                    stockBefore: $stockBefore,
                    stockAfter: $stockAfter,
                    userId: $request->user()->id,
                    notes: "Penjualan {$transaction->invoice_number}",
                    referenceType: Transaction::class,
                    referenceId: $transaction->id
                );
            }

            ActivityLog::record(
                action: 'transaction.created',
                description: "Transaksi penjualan {$transaction->invoice_number} senilai Rp ".number_format($transaction->total_amount, 0, ',', '.'),
                userId: $request->user()->id,
                subject: $transaction,
                properties: ['total_amount' => $transaction->total_amount]
            );

            return $transaction->load(['items.product:id,name,unit,sku', 'user:id,name']);
        });

        $lowWarnings = [];
        foreach ($transaction->items as $item) {
            if ($item->product) {
                $freshProduct = Product::find($item->product_id);
                if ($freshProduct && $freshProduct->stock === 0) {
                    $lowWarnings[] = "{$freshProduct->name} habis (0 {$freshProduct->unit})";
                } elseif ($freshProduct && $freshProduct->stock <= $freshProduct->min_stock) {
                    $lowWarnings[] = "{$freshProduct->name} menipis (sisa {$freshProduct->stock} {$freshProduct->unit})";
                }
            }
        }

        $redirect = redirect()->route('pos.index')
            ->with('success', "Transaksi {$transaction->invoice_number} berhasil disimpan.")
            ->with('receipt', $transaction);

        if (count($lowWarnings) > 0) {
            $redirect->with('warning', 'Peringatan stok otomatis: '.implode(', ', $lowWarnings).'.');
        }

        return $redirect;
    }
}
