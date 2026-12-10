<?php

namespace App\Http\Middleware;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'role' => $request->user()->role,
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'receipt' => fn () => $request->session()->get('receipt'),
            ],
            'stockAlerts' => function () use ($request) {
                if (! $request->user() || ! Schema::hasTable('products')) {
                    return null;
                }

                $lowStockQuery = Product::where('is_active', true)
                    ->where('stock', '>', 0)
                    ->whereColumn('stock', '<=', 'min_stock')
                    ->orderBy('stock');

                $outOfStockQuery = Product::where('is_active', true)
                    ->where('stock', 0)
                    ->orderBy('name');

                return [
                    'low_stock_count' => (clone $lowStockQuery)->count(),
                    'out_of_stock_count' => (clone $outOfStockQuery)->count(),
                    'low_stock_items' => (clone $lowStockQuery)->limit(5)->get(['id', 'name', 'stock', 'min_stock', 'unit']),
                    'out_of_stock_items' => (clone $outOfStockQuery)->limit(5)->get(['id', 'name', 'unit']),
                ];
            },
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
        ];
    }
}
