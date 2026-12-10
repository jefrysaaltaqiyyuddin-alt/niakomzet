<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $categoryId = $request->input('category_id');
        $lowStockOnly = $request->boolean('low_stock');
        $stockStatus = $request->string('stock_status')->toString();
        $sortBy = $request->string('sort_by', 'name')->toString();
        $sortDir = $request->string('sort_dir', 'asc')->toString() === 'desc' ? 'desc' : 'asc';

        $allowedSorts = ['name', 'stock', 'selling_price', 'cost_price', 'created_at'];
        if (! in_array($sortBy, $allowedSorts, true)) {
            $sortBy = 'name';
        }

        $query = Product::with('category:id,name')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($lowStockOnly, fn ($q) => $q->whereColumn('stock', '<=', 'min_stock'))
            ->when($stockStatus === 'out', fn ($q) => $q->where('stock', 0))
            ->when($stockStatus === 'low', fn ($q) => $q->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock'))
            ->when($stockStatus === 'available', fn ($q) => $q->whereColumn('stock', '>', 'min_stock'))
            ->orderByDesc('is_active')
            ->orderBy($sortBy, $sortDir);

        $summaryStats = [
            'total' => Product::count(),
            'aman' => Product::where('is_active', true)->whereColumn('stock', '>', 'min_stock')->count(),
            'menipis' => Product::where('is_active', true)->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock')->count(),
            'habis' => Product::where('is_active', true)->where('stock', 0)->count(),
        ];

        return Inertia::render('Products/Index', [
            'products' => $query->paginate(15)->withQueryString(),
            'stats' => $summaryStats,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId,
                'low_stock' => $lowStockOnly,
                'stock_status' => $stockStatus,
                'sort_by' => $sortBy,
                'sort_dir' => $sortDir,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku'],
            'name' => ['required', 'string', 'max:150'],
            'image' => ['nullable', 'string', 'max:500'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'unit' => ['required', 'string', 'max:30'],
            'cost_price' => ['required', 'integer', 'min:0'],
            'selling_price' => ['required', 'integer', 'min:1'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
        ]);

        $imagePath = $validated['image'] ?? null;
        if ($request->hasFile('image_file')) {
            $storedPath = $request->file('image_file')->store('products', 'public');
            $imagePath = Storage::disk('public')->url($storedPath);
        }

        unset($validated['image_file']);

        DB::transaction(function () use ($validated, $imagePath, $request) {
            $product = Product::create([
                ...$validated,
                'image' => $imagePath,
                'is_active' => true,
            ]);

            if ($product->stock > 0) {
                StockMovement::record(
                    product: $product,
                    type: StockMovement::TYPE_IN,
                    quantity: $product->stock,
                    stockBefore: 0,
                    stockAfter: $product->stock,
                    userId: $request->user()?->id,
                    notes: 'Stok awal produk baru'
                );
            }

            ActivityLog::record(
                action: 'product.created',
                description: "Menambahkan produk {$product->name} ({$product->sku})",
                userId: $request->user()?->id,
                subject: $product
            );
        });

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku,'.$product->id],
            'name' => ['required', 'string', 'max:150'],
            'image' => ['nullable', 'string', 'max:500'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'unit' => ['required', 'string', 'max:30'],
            'cost_price' => ['required', 'integer', 'min:0'],
            'selling_price' => ['required', 'integer', 'min:1'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $oldImage = $product->image;
        $imagePath = $validated['image'] ?? $oldImage;
        if ($request->hasFile('image_file')) {
            $storedPath = $request->file('image_file')->store('products', 'public');
            $imagePath = Storage::disk('public')->url($storedPath);
            $this->deleteUnusedStoredImage($oldImage, $product->id);
        }

        unset($validated['image_file']);

        DB::transaction(function () use ($product, $validated, $imagePath, $request) {
            $locked = Product::where('id', $product->id)->lockForUpdate()->firstOrFail();
            $stockBefore = $locked->stock;
            $stockAfter = (int) $validated['stock'];

            $locked->update([
                ...$validated,
                'image' => $imagePath,
            ]);

            if ($stockBefore !== $stockAfter) {
                StockMovement::record(
                    product: $locked,
                    type: StockMovement::TYPE_ADJUSTMENT,
                    quantity: abs($stockAfter - $stockBefore),
                    stockBefore: $stockBefore,
                    stockAfter: $stockAfter,
                    userId: $request->user()?->id,
                    notes: 'Penyesuaian stok melalui edit produk'
                );
            }

            ActivityLog::record(
                action: 'product.updated',
                description: "Memperbarui produk {$locked->name} ({$locked->sku})",
                userId: $request->user()?->id,
                subject: $locked
            );
        });

        return redirect()->route('products.index')
            ->with('success', 'Data produk berhasil diperbarui.');
    }

    public function adjustStock(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['sometimes', 'in:in,out,adjustment'],
            'addition' => ['required_without:quantity', 'integer', 'min:1'],
            'quantity' => ['required_without:addition', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $type = $validated['type'] ?? StockMovement::TYPE_IN;
        $qtyInput = (int) ($validated['quantity'] ?? $validated['addition']);

        DB::transaction(function () use ($product, $type, $qtyInput, $validated, $request) {
            $locked = Product::where('id', $product->id)->lockForUpdate()->firstOrFail();
            $stockBefore = $locked->stock;

            if ($type === StockMovement::TYPE_OUT) {
                if ($qtyInput <= 0) {
                    throw ValidationException::withMessages(['quantity' => 'Jumlah stok keluar harus lebih dari 0.']);
                }
                if ($locked->stock < $qtyInput) {
                    throw ValidationException::withMessages(['quantity' => "Stok {$locked->name} tidak mencukupi."]);
                }
                $stockAfter = $stockBefore - $qtyInput;
                $movementQty = $qtyInput;
            } elseif ($type === StockMovement::TYPE_ADJUSTMENT) {
                $stockAfter = $qtyInput;
                $movementQty = abs($stockAfter - $stockBefore);
            } else {
                if ($qtyInput <= 0) {
                    throw ValidationException::withMessages(['quantity' => 'Jumlah stok masuk harus lebih dari 0.']);
                }
                $stockAfter = $stockBefore + $qtyInput;
                $movementQty = $qtyInput;
            }

            $locked->update(['stock' => $stockAfter]);

            StockMovement::record(
                product: $locked,
                type: $type,
                quantity: $movementQty,
                stockBefore: $stockBefore,
                stockAfter: $stockAfter,
                userId: $request->user()?->id,
                notes: $validated['notes'] ?? ($type === StockMovement::TYPE_IN ? 'Penambahan stok manual' : ($type === StockMovement::TYPE_OUT ? 'Pengurangan stok manual' : 'Penyesuaian stok opname'))
            );

            ActivityLog::record(
                action: 'stock.adjusted',
                description: "Penyesuaian stok {$locked->name}: {$stockBefore} -> {$stockAfter} ({$type})",
                userId: $request->user()?->id,
                subject: $locked
            );
        });

        return $request->headers->has('referer')
            ? redirect()->back()->with('success', "Stok {$product->name} berhasil diperbarui.")
            : redirect()->route('products.index')->with('success', "Stok {$product->name} berhasil diperbarui.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->transactionItems()->exists()) {
            $product->update(['is_active' => false]);

            ActivityLog::record(
                action: 'product.deactivated',
                description: "Menonaktifkan produk {$product->name} ({$product->sku})",
                subject: $product
            );

            return redirect()->route('products.index')
                ->with('success', "Produk {$product->name} dinonaktifkan karena sudah memiliki riwayat transaksi.");
        }

        $oldImage = $product->image;
        $productName = $product->name;
        $product->delete();
        $this->deleteUnusedStoredImage($oldImage);

        ActivityLog::record(
            action: 'product.deleted',
            description: "Menghapus produk {$productName}"
        );

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil dihapus.');
    }

    private function deleteUnusedStoredImage(?string $imageUrl, ?int $excludeProductId = null): void
    {
        if (! $imageUrl || ! str_contains($imageUrl, '/storage/products/')) {
            return;
        }

        $stillUsed = Product::where('image', $imageUrl)
            ->when($excludeProductId, fn ($q) => $q->where('id', '!=', $excludeProductId))
            ->exists();

        if ($stillUsed) {
            return;
        }

        $relativePath = substr($imageUrl, strpos($imageUrl, '/storage/') + strlen('/storage/'));
        if ($relativePath !== '') {
            Storage::disk('public')->delete($relativePath);
        }
    }
}
