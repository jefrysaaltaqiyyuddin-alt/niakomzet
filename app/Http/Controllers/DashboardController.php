<?php

namespace App\Http\Controllers;

use App\Models\CashExpense;
use App\Models\CashierShift;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $period = $request->string('period', 'weekly')->toString();
        $today = Carbon::today();

        $todayRevenue = (int) Transaction::where('status', '!=', Transaction::STATUS_REFUNDED)
            ->whereDate('created_at', $today)
            ->sum('total_amount');
        $todayTransactions = Transaction::where('status', '!=', Transaction::STATUS_REFUNDED)
            ->whereDate('created_at', $today)
            ->count();
        $avgTransaction = $todayTransactions > 0 ? (int) round($todayRevenue / $todayTransactions) : 0;

        $todayCost = (int) TransactionItem::whereHas('transaction', fn ($q) => $q->where('status', '!=', Transaction::STATUS_REFUNDED)->whereDate('created_at', $today))
            ->select(DB::raw('SUM(cost_price * quantity) as total_cost'))
            ->value('total_cost');
        $todayGrossProfit = $todayRevenue - $todayCost;

        $totalProducts = Product::where('is_active', true)->count();

        $lowStockProducts = Product::with('category:id,name')
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->get();

        $outOfStockCount = Product::where('is_active', true)->where('stock', 0)->count();

        $chart = $this->buildChartData($period);

        $topProducts = TransactionItem::whereHas('transaction', fn ($q) => $q->where('status', '!=', Transaction::STATUS_REFUNDED))
            ->select(
                'product_id',
                DB::raw('SUM(quantity) as total_qty'),
                DB::raw('SUM(subtotal) as total_revenue'),
                DB::raw('SUM(subtotal - (cost_price * quantity)) as gross_profit')
            )
            ->with('product:id,name,unit')
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get()
            ->map(fn ($item) => [
                'name' => $item->product?->name ?? 'Produk Dihapus',
                'unit' => $item->product?->unit ?? 'pcs',
                'total_qty' => (int) $item->total_qty,
                'total_revenue' => (int) $item->total_revenue,
                'gross_profit' => (int) $item->gross_profit,
            ]);

        $mostProfitableProducts = TransactionItem::whereHas('transaction', fn ($q) => $q->where('status', '!=', Transaction::STATUS_REFUNDED))
            ->select(
                'product_id',
                DB::raw('SUM(quantity) as total_qty'),
                DB::raw('SUM(subtotal - (cost_price * quantity)) as gross_profit')
            )
            ->with('product:id,name,unit')
            ->groupBy('product_id')
            ->orderByDesc('gross_profit')
            ->limit(5)
            ->get()
            ->map(fn ($item) => [
                'name' => $item->product?->name ?? 'Produk Dihapus',
                'unit' => $item->product?->unit ?? 'pcs',
                'total_qty' => (int) $item->total_qty,
                'gross_profit' => (int) $item->gross_profit,
            ]);

        $lowestProducts = Product::where('is_active', true)
            ->withSum('transactionItems as total_qty_sold', 'quantity')
            ->orderByRaw('COALESCE(total_qty_sold, 0) asc')
            ->limit(5)
            ->get(['id', 'name', 'unit', 'stock'])
            ->map(fn ($p) => [
                'name' => $p->name,
                'unit' => $p->unit,
                'stock' => $p->stock,
                'total_qty' => (int) ($p->total_qty_sold ?? 0),
            ]);

        $recentTransactions = Transaction::with('user:id,name')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $activeShifts = CashierShift::with('user:id,name')
            ->where('status', CashierShift::STATUS_OPEN)
            ->orderByDesc('opened_at')
            ->get()
            ->map(function ($shift) {
                $totals = $shift->computeLiveTotals();
                return [
                    'id' => $shift->id,
                    'cashier_name' => $shift->user?->name ?? '-',
                    'opened_at' => $shift->opened_at,
                    'opening_cash' => $shift->opening_cash,
                    'expected_cash' => $totals['expected_cash'],
                    'cash_sales_total' => $totals['cash_sales_total'],
                    'non_cash_sales_total' => $totals['non_cash_sales_total'],
                    'expenses_total' => $totals['expenses_total'],
                ];
            });

        $todayExpenses = (int) CashExpense::where('approval_status', CashExpense::STATUS_APPROVED)
            ->whereDate('expense_date', $today)
            ->sum('amount');

        $pendingRefunds = Transaction::with('user:id,name')
            ->where('status', Transaction::STATUS_REFUND_REQUESTED)
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'invoice_number', 'user_id', 'total_amount', 'refund_reason', 'refund_requested_at']);

        $pendingExpenses = CashExpense::with('user:id,name')
            ->where('approval_status', CashExpense::STATUS_PENDING)
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'user_id', 'category', 'amount', 'description', 'expense_date']);

        return Inertia::render('Dashboard', [
            'kpis' => [
                'today_revenue' => $todayRevenue,
                'today_transactions' => $todayTransactions,
                'today_gross_profit' => $todayGrossProfit,
                'avg_transaction' => $avgTransaction,
                'total_products' => $totalProducts,
                'low_stock_count' => $lowStockProducts->count(),
                'out_of_stock_count' => $outOfStockCount,
                'today_expenses' => $todayExpenses,
            ],
            'period' => $period,
            'chart' => $chart,
            'lowStockProducts' => $lowStockProducts,
            'topProducts' => $topProducts,
            'lowestProducts' => $lowestProducts,
            'mostProfitableProducts' => $mostProfitableProducts,
            'recentTransactions' => $recentTransactions,
            'kasirOps' => [
                'active_shifts' => $activeShifts,
                'pending_refunds' => $pendingRefunds,
                'pending_refunds_count' => Transaction::where('status', Transaction::STATUS_REFUND_REQUESTED)->count(),
                'pending_expenses' => $pendingExpenses,
                'pending_expenses_count' => CashExpense::where('approval_status', CashExpense::STATUS_PENDING)->count(),
            ],
        ]);
    }

    private function buildChartData(string $period): array
    {
        $labels = [];
        $revenues = [];
        $counts = [];
        $isCurrent = [];
        $previousTotal = 0;

        if ($period === '12w') {
            $now = Carbon::now();
            for ($i = 11; $i >= 0; $i--) {
                $start = $now->copy()->subWeeks($i)->startOfWeek();
                $end = $start->copy()->endOfWeek();
                $labels[] = $start->format('d M');
                $revenues[] = (int) Transaction::whereBetween('created_at', [$start, $end])->sum('total_amount');
                $counts[] = Transaction::whereBetween('created_at', [$start, $end])->count();
                $isCurrent[] = $i === 0;
            }
            $prevStart = $now->copy()->subWeeks(23)->startOfWeek();
            $prevEnd = $now->copy()->subWeeks(12)->endOfWeek();
            $previousTotal = (int) Transaction::whereBetween('created_at', [$prevStart, $prevEnd])->sum('total_amount');
        } elseif ($period === 'monthly') {
            $now = Carbon::now();
            for ($m = 1; $m <= 12; $m++) {
                $start = Carbon::create($now->year, $m, 1)->startOfMonth();
                $end = $start->copy()->endOfMonth();
                $labels[] = $start->translatedFormat('M Y');
                $revenues[] = (int) Transaction::whereBetween('created_at', [$start, $end])->sum('total_amount');
                $counts[] = Transaction::whereBetween('created_at', [$start, $end])->count();
                $isCurrent[] = $m === $now->month;
            }
            $prevStart = Carbon::create($now->year - 1, 1, 1)->startOfYear();
            $prevEnd = $prevStart->copy()->endOfYear();
            $previousTotal = (int) Transaction::whereBetween('created_at', [$prevStart, $prevEnd])->sum('total_amount');
        } elseif ($period === 'yearly') {
            $currentYear = Carbon::now()->year;
            for ($y = $currentYear - 4; $y <= $currentYear; $y++) {
                $start = Carbon::create($y, 1, 1)->startOfYear();
                $end = $start->copy()->endOfYear();
                $labels[] = (string) $y;
                $revenues[] = (int) Transaction::whereBetween('created_at', [$start, $end])->sum('total_amount');
                $counts[] = Transaction::whereBetween('created_at', [$start, $end])->count();
                $isCurrent[] = $y === $currentYear;
            }
            $prevStart = Carbon::create($currentYear - 9, 1, 1)->startOfYear();
            $prevEnd = Carbon::create($currentYear - 5, 12, 31)->endOfYear();
            $previousTotal = (int) Transaction::whereBetween('created_at', [$prevStart, $prevEnd])->sum('total_amount');
        } else {
            for ($i = 6; $i >= 0; $i--) {
                $day = Carbon::today()->subDays($i);
                $labels[] = $day->format('d M');
                $revenues[] = (int) Transaction::whereDate('created_at', $day)->sum('total_amount');
                $counts[] = Transaction::whereDate('created_at', $day)->count();
                $isCurrent[] = $i === 0;
            }
            $prevStart = Carbon::today()->subDays(13)->startOfDay();
            $prevEnd = Carbon::today()->subDays(7)->endOfDay();
            $previousTotal = (int) Transaction::whereBetween('created_at', [$prevStart, $prevEnd])->sum('total_amount');
        }

        $totalRevenue = array_sum($revenues);
        $totalCount = array_sum($counts);
        $avgRevenue = count($revenues) > 0 ? (int) round($totalRevenue / count($revenues)) : 0;
        $growthPercent = $previousTotal > 0
            ? round((($totalRevenue - $previousTotal) / $previousTotal) * 100, 1)
            : ($totalRevenue > 0 ? 100.0 : 0.0);

        return [
            'labels' => $labels,
            'revenues' => $revenues,
            'counts' => $counts,
            'isCurrent' => $isCurrent,
            'summary' => [
                'total_revenue' => $totalRevenue,
                'previous_revenue' => $previousTotal,
                'growth_percent' => $growthPercent,
                'avg_revenue' => $avgRevenue,
                'total_transactions' => $totalCount,
            ],
        ];
    }
}
