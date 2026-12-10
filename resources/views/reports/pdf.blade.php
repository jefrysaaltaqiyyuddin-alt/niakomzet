<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan NaikOmzet</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        h1 { font-size: 18px; margin: 0 0 4px; color: #0f172a; }
        p.sub { margin: 0 0 14px; color: #64748b; font-size: 10px; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .summary td { border: 1px solid #cbd5e1; padding: 8px; width: 25%; }
        .summary .label { font-size: 9px; color: #64748b; text-transform: uppercase; }
        .summary .val { font-size: 13px; font-weight: bold; margin-top: 3px; }
        h2 { font-size: 13px; margin: 14px 0 6px; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.data th, table.data td { border: 1px solid #e2e8f0; padding: 6px 8px; text-align: left; }
        table.data th { background: #f8fafc; font-size: 10px; text-transform: uppercase; color: #475569; }
        .right { text-align: right !important; }
        .center { text-align: center !important; }
    </style>
</head>
<body>
    <h1>LAPORAN PENJUALAN &amp; LABA KOTOR — TOKO FIRMAN (NAIKOMZET)</h1>
    <p class="sub">Periode: {{ $startDate }} s.d. {{ $endDate }} | Dicetak: {{ now()->format('d/m/Y H:i') }}</p>

    <table class="summary">
        <tr>
            <td>
                <div class="label">Total Omzet</div>
                <div class="val">Rp {{ number_format($summary['total_revenue'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="label">Total HPP</div>
                <div class="val">Rp {{ number_format($summary['total_cost'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="label">Estimasi Laba Kotor</div>
                <div class="val">Rp {{ number_format($summary['gross_profit'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="label">Total Transaksi (Tunai)</div>
                <div class="val">{{ $summary['total_transactions'] }} nota</div>
            </td>
        </tr>
    </table>

    <h2>Ringkasan Produk Terjual</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Produk</th>
                <th class="center">Qty Terjual</th>
                <th class="right">Total Omzet</th>
                <th class="right">Estimasi Laba Kotor</th>
            </tr>
        </thead>
        <tbody>
            @forelse($productRows as $p)
            <tr>
                <td>{{ $p['name'] }}</td>
                <td class="center">{{ $p['total_qty'] }} {{ $p['unit'] }}</td>
                <td class="right">Rp {{ number_format($p['total_revenue'], 0, ',', '.') }}</td>
                <td class="right">Rp {{ number_format($p['gross_profit'], 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr><td colspan="4" class="center">Tidak ada data produk terjual.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Daftar Transaksi Penjualan</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Invoice</th>
                <th>Tanggal</th>
                <th>Kasir</th>
                <th>Pelanggan</th>
                <th>Metode</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $tx)
            <tr>
                <td>{{ $tx->invoice_number }}</td>
                <td>{{ $tx->created_at->format('d/m/Y H:i') }}</td>
                <td>{{ $tx->user?->name ?? '-' }}</td>
                <td>{{ $tx->customer_name ?? 'Pelanggan Umum' }}</td>
                <td>{{ strtoupper($tx->payment_method) }}</td>
                <td class="right">Rp {{ number_format($tx->total_amount, 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr><td colspan="6" class="center">Tidak ada transaksi pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
