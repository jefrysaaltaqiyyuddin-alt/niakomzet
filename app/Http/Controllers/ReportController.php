<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $data = $this->buildReportData($request);

        return Inertia::render('Reports/Index', [
            'filters' => [
                'start_date' => $data['startDate'],
                'end_date' => $data['endDate'],
                'group_by' => $data['groupBy'],
            ],
            'summary' => $data['summary'],
            'paymentBreakdown' => $data['paymentBreakdown'],
            'periodRows' => $data['periodRows'],
            'productRows' => $data['productRows'],
            'salesRows' => $data['transactions']->map(fn ($tx) => [
                'id' => $tx->id,
                'invoice_number' => $tx->invoice_number,
                'created_at' => $tx->created_at->toIso8601String(),
                'cashier_name' => $tx->user?->name ?? '-',
                'customer_name' => $tx->customer_name ?? 'Pelanggan Umum',
                'payment_method' => $tx->payment_method,
                'total_amount' => $tx->total_amount,
                'items_count' => $tx->items->sum('quantity'),
            ])->values(),
        ]);
    }

    public function exportPdf(Request $request): HttpResponse
    {
        $data = $this->buildReportData($request);

        $pdf = Pdf::loadView('reports.pdf', $data)->setPaper('a4', 'portrait');

        return $pdf->download("laporan-naikomzet-{$data['startDate']}-sd-{$data['endDate']}.pdf");
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $data = $this->buildReportData($request);
        $filename = "laporan-naikomzet-{$data['startDate']}-sd-{$data['endDate']}.xls";

        return response()->streamDownload(function () use ($data) {
            echo "\xEF\xBB\xBF";
            echo '<table border="1">';
            echo '<tr><th colspan="6">LAPORAN PENJUALAN &amp; LABA KOTOR NAIKOMZET ('.$data['startDate'].' s.d. '.$data['endDate'].')</th></tr>';
            echo '<tr><th>Total Omzet</th><td>'.$data['summary']['total_revenue'].'</td><th>Total HPP</th><td>'.$data['summary']['total_cost'].'</td><th>Estimasi Laba Kotor</th><td>'.$data['summary']['gross_profit'].'</td></tr>';
            echo '<tr><th colspan="6"></th></tr>';
            echo '<tr><th>Invoice</th><th>Tanggal</th><th>Kasir</th><th>Pelanggan</th><th>Metode</th><th>Total</th></tr>';
            foreach ($data['transactions'] as $tx) {
                echo '<tr>';
                echo '<td>'.e($tx->invoice_number).'</td>';
                echo '<td>'.e($tx->created_at->format('Y-m-d H:i')).'</td>';
                echo '<td>'.e($tx->user?->name ?? '-').'</td>';
                echo '<td>'.e($tx->customer_name ?? 'Pelanggan Umum').'</td>';
                echo '<td>'.e(strtoupper($tx->payment_method)).'</td>';
                echo '<td>'.$tx->total_amount.'</td>';
                echo '</tr>';
            }
            echo '<tr><th colspan="6"></th></tr>';
            echo '<tr><th>Produk</th><th>Qty Terjual</th><th>Satuan</th><th>Omzet Produk</th><th>HPP Produk</th><th>Estimasi Laba Kotor</th></tr>';
            foreach ($data['productRows'] as $p) {
                echo '<tr>';
                echo '<td>'.e($p['name']).'</td>';
                echo '<td>'.$p['total_qty'].'</td>';
                echo '<td>'.e($p['unit']).'</td>';
                echo '<td>'.$p['total_revenue'].'</td>';
                echo '<td>'.$p['total_cost'].'</td>';
                echo '<td>'.$p['gross_profit'].'</td>';
                echo '</tr>';
            }
            echo '</table>';
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    private function buildReportData(Request $request): array
    {
        $startDate = $request->string('start_date', Carbon::now()->startOfMonth()->toDateString())->toString();
        $endDate = $request->string('end_date', Carbon::now()->toDateString())->toString();
        $groupBy = $request->string('group_by', 'daily')->toString();
        if (! in_array($groupBy, ['daily', 'weekly', 'monthly', 'yearly'], true)) {
            $groupBy = 'daily';
        }

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        $transactions = Transaction::with(['user:id,name', 'items'])
            ->where('status', '!=', Transaction::STATUS_REFUNDED)
            ->whereBetween('created_at', [$start, $end])
            ->orderByDesc('id')
            ->get();

        $totalRevenue = (int) $transactions->sum('total_amount');
        $totalTransactions = $transactions->count();

        $totalCost = (int) TransactionItem::whereHas('transaction', fn ($q) => $q->where('status', '!=', Transaction::STATUS_REFUNDED)->whereBetween('created_at', [$start, $end]))
            ->select(DB::raw('SUM(cost_price * quantity) as total_cost'))
            ->value('total_cost');

        $grossProfit = $totalRevenue - $totalCost;

        $paymentBreakdown = [
            'tunai' => [
                'count' => $transactions->where('payment_method', 'tunai')->count(),
                'total' => (int) $transactions->where('payment_method', 'tunai')->sum('total_amount'),
            ],
            'qris' => [
                'count' => $transactions->where('payment_method', 'qris')->count(),
                'total' => (int) $transactions->where('payment_method', 'qris')->sum('total_amount'),
            ],
            'transfer' => [
                'count' => $transactions->where('payment_method', 'transfer')->count(),
                'total' => (int) $transactions->where('payment_method', 'transfer')->sum('total_amount'),
            ],
        ];

        $periodRows = $transactions
            ->groupBy(function ($tx) use ($groupBy) {
                $dt = Carbon::parse($tx->created_at);
                return match ($groupBy) {
                    'weekly' => $dt->copy()->startOfWeek()->format('Y-m-d'),
                    'monthly' => $dt->format('Y-m'),
                    'yearly' => $dt->format('Y'),
                    default => $dt->format('Y-m-d'),
                };
            })
            ->map(function ($group, $key) use ($groupBy) {
                $rev = (int) $group->sum('total_amount');
                $cost = (int) $group->flatMap->items->sum(fn ($item) => $item->cost_price * $item->quantity);
                $label = match ($groupBy) {
                    'weekly' => 'Minggu '.Carbon::parse($key)->format('d M Y'),
                    'monthly' => Carbon::createFromFormat('Y-m', $key)->translatedFormat('F Y'),
                    'yearly' => $key,
                    default => Carbon::parse($key)->format('d M Y'),
                };

                return [
                    'period_key' => $key,
                    'label' => $label,
                    'transaction_count' => $group->count(),
                    'total_revenue' => $rev,
                    'total_cost' => $cost,
                    'gross_profit' => $rev - $cost,
                ];
            })
            ->sortByDesc('period_key')
            ->values()
            ->all();

        $productRows = TransactionItem::whereHas('transaction', fn ($q) => $q->where('status', '!=', Transaction::STATUS_REFUNDED)->whereBetween('created_at', [$start, $end]))
            ->select(
                'product_id',
                DB::raw('SUM(quantity) as total_qty'),
                DB::raw('SUM(subtotal) as total_revenue'),
                DB::raw('SUM(cost_price * quantity) as total_cost')
            )
            ->with('product:id,name,unit')
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->get()
            ->map(function ($row) {
                $rev = (int) $row->total_revenue;
                $cost = (int) $row->total_cost;
                return [
                    'name' => $row->product?->name ?? 'Produk Dihapus',
                    'unit' => $row->product?->unit ?? 'pcs',
                    'total_qty' => (int) $row->total_qty,
                    'total_revenue' => $rev,
                    'total_cost' => $cost,
                    'gross_profit' => $rev - $cost,
                ];
            })
            ->all();

        return [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'groupBy' => $groupBy,
            'transactions' => $transactions,
            'summary' => [
                'total_revenue' => $totalRevenue,
                'total_transactions' => $totalTransactions,
                'total_cost' => $totalCost,
                'gross_profit' => $grossProfit,
            ],
            'paymentBreakdown' => $paymentBreakdown,
            'periodRows' => $periodRows,
            'productRows' => $productRows,
        ];
    }
}
