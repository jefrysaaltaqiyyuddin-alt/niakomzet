<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StockInfoController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->toString());
        $categoryId = $request->input('category_id');
        $status = $request->string('status')->toString();

        $products = Product::with('category:id,name')
            ->where('is_active', true)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($status === 'out', fn ($q) => $q->where('stock', 0))
            ->when($status === 'low', fn ($q) => $q->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock'))
            ->when($status === 'available', fn ($q) => $q->whereColumn('stock', '>', 'min_stock'))
            ->orderByRaw('CASE WHEN stock = 0 THEN 0 WHEN stock <= min_stock THEN 1 ELSE 2 END')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'available' => Product::where('is_active', true)->whereColumn('stock', '>', 'min_stock')->count(),
            'low' => Product::where('is_active', true)->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock')->count(),
            'out' => Product::where('is_active', true)->where('stock', 0)->count(),
        ];

        $categories = Category::orderBy('name')->get(['id', 'name']);

        return Inertia::render('Stocks/ReadOnly', [
            'products' => $products,
            'categories' => $categories,
            'summary' => $summary,
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId,
                'status' => $status,
            ],
        ]);
    }
}
