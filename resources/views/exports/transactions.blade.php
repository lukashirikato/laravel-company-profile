<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Transaksi</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 10px; color: #1c1c1c; }
        h1 { font-size: 16px; margin: 0 0 4px; color: #7a2b4a; }
        .meta { font-size: 10px; color: #555; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #7a2b4a; color: #fff; text-align: left; padding: 6px 6px; font-size: 9px; }
        td { padding: 5px 6px; border-bottom: 1px solid #eee; }
        tr:nth-child(even) td { background: #faf5f7; }
        .num { text-align: right; }
        .total { margin-top: 10px; text-align: right; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Laporan Transaksi — FTM Society</h1>
    <div class="meta">
        Periode: {{ $from ?: 'awal' }} s/d {{ $to ?: 'sekarang' }}
        @if($status) · Status: {{ $status }} @endif
        · Dicetak: {{ now()->format('d M Y H:i') }}
        · Total: {{ $transactions->count() }} transaksi
    </div>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Order Code</th>
                <th>Customer</th>
                <th>Paket</th>
                <th class="num">Amount</th>
                <th>Metode</th>
                <th>Status</th>
                <th>Transaction ID</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $t)
                <tr>
                    <td>{{ optional($t->created_at)->format('d/m/Y H:i') }}</td>
                    <td>{{ $t->order_id }}</td>
                    <td>{{ $t->customer_name ?? ($t->customer->name ?? '-') }}</td>
                    <td>{{ $t->package->name ?? '-' }}</td>
                    <td class="num">Rp {{ number_format((float) $t->amount, 0, ',', '.') }}</td>
                    <td>{{ strtoupper(str_replace('_', ' ', (string) $t->payment_type)) }}</td>
                    <td>{{ ucfirst((string) $t->status) }}</td>
                    <td>{{ $t->transaction_id }}</td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;padding:20px;color:#999;">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="total">
        Total: Rp {{ number_format((float) $transactions->sum('amount'), 0, ',', '.') }}
    </div>
</body>
</html>
