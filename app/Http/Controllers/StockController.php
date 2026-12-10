<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StockController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $status = $request->string('status')->toString(); // available, low, out
        $movementType = $request->string('movement_type')->toString();

        $products = Product::with('category:id,name')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->when($status === 'out', fn ($q) => $q->where('stock', 0))
            ->when($status === 'low', fn ($q) => $q->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock'))
            ->when($status === 'available', fn ($q) => $q->whereColumn('stock', '>', 'min_stock'))
            ->orderByRaw('CASE WHEN stock = 0 THEN 0 WHEN stock <= min_stock THEN 1 ELSE 2 END')
            ->orderBy('name')
            ->paginate(12, ['*'], 'products_page')
            ->withQueryString();

        $movements = StockMovement::with(['product:id,name,sku,unit', 'user:id,name'])
            ->when($search !== '', fn ($q) => $q->whereHas('product', fn ($p) => $p->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%")))
            ->when($movementType !== '', fn ($q) => $q->where('type', $movementType))
            ->latest()
            ->paginate(15, ['*'], 'movements_page')
            ->withQueryString();

        $summary = [
            'available' => Product::where('is_active', true)->whereColumn('stock', '>', 'min_stock')->count(),
            'low' => Product::where('is_active', true)->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock')->count(),
            'out' => Product::where('is_active', true)->where('stock', 0)->count(),
        ];

        return Inertia::render('Stocks/Index', [
            'products' => $products,
            'movements' => $movements,
            'summary' => $summary,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'movement_type' => $movementType,
            ],
        ]);
    }
}
