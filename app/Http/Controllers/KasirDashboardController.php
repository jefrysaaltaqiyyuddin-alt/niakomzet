<?php

namespace App\Http\Controllers;

use App\Models\CashierShift;
use App\Models\Product;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KasirDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $today = Carbon::today();

        $todayQuery = Transaction::where('user_id', $user->id)
            ->where('status', '!=', Transaction::STATUS_REFUNDED)
            ->whereDate('created_at', $today);

        $todaySales = (int) (clone $todayQuery)->sum('total_amount');
        $todayTransactions = (int) (clone $todayQuery)->count();
        $todayCash = (int) (clone $todayQuery)->where('payment_method', 'tunai')->sum('total_amount');
        $todayNonCash = (int) (clone $todayQuery)->whereIn('payment_method', ['qris', 'transfer'])->sum('total_amount');

        $lowStockQuery = Product::with('category:id,name')
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock');

        $lowStockCount = (clone $lowStockQuery)->count();
        $lowStockProducts = (clone $lowStockQuery)->limit(5)->get(['id', 'category_id', 'name', 'sku', 'stock', 'min_stock', 'unit']);

        $outOfStockQuery = Product::with('category:id,name')
            ->where('is_active', true)
            ->where('stock', 0)
            ->orderBy('name');

        $outOfStockCount = (clone $outOfStockQuery)->count();
        $outOfStockProducts = (clone $outOfStockQuery)->limit(5)->get(['id', 'category_id', 'name', 'sku', 'stock', 'unit']);

        $recentTransactions = Transaction::where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'invoice_number', 'customer_name', 'payment_method', 'discount_amount', 'total_amount', 'status', 'created_at']);

        $activeShift = CashierShift::where('user_id', $user->id)
            ->where('status', CashierShift::STATUS_OPEN)
            ->latest('opened_at')
            ->first();

        $shiftTotals = $activeShift ? $activeShift->computeLiveTotals() : null;

        return Inertia::render('Kasir/Dashboard', [
            'summary' => [
                'today_sales' => $todaySales,
                'today_transactions' => $todayTransactions,
                'today_cash' => $todayCash,
                'today_non_cash' => $todayNonCash,
            ],
            'operational' => [
                'shift_is_open' => $activeShift !== null,
                'shift_module_ready' => true,
                'opening_balance' => $activeShift ? (int) $activeShift->opening_cash : 0,
                'current_cash' => $shiftTotals ? $shiftTotals['expected_cash'] : $todayCash,
                'shift_expenses' => $shiftTotals ? $shiftTotals['expenses_total'] : 0,
                'opened_at' => $activeShift?->opened_at,
                'low_stock_count' => $lowStockCount,
                'out_of_stock_count' => $outOfStockCount,
            ],
            'lowStockProducts' => $lowStockProducts,
            'outOfStockProducts' => $outOfStockProducts,
            'recentTransactions' => $recentTransactions,
        ]);
    }
}
