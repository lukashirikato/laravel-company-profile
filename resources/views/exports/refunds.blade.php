<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Refund</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 10px; color: #1c1c1c; }
        h1 { font-size: 16px; margin: 0 0 4px; color: #7a2b4a; }
        .meta { font-size: 10px; color: #555; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #7a2b4a; color: #fff; text-align: left; padding: 6px; font-size: 9px; }
        td { padding: 5px 6px; border-bottom: 1px solid #eee; }
        tr:nth-child(even) td { background: #faf5f7; }
        .num { text-align: right; }
        .total { margin-top: 10px; text-align: right; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Laporan Refund - FTM Society</h1>
    <div class="meta">
        Periode: {{ $from ?: 'awal' }} s/d {{ $to ?: 'sekarang' }}
        @if($status) | Status: {{ $status }} @endif
        | Dicetak: {{ now()->format('d M Y H:i') }}
        | Total: {{ $refunds->count() }} refund
    </div>

    <table>
        <thead>
            <tr>
                <th>Diajukan</th>
                <th>Order</th>
                <th>Member</th>
                <th>Paket</th>
                <th class="num">Nominal</th>
                <th>Status</th>
                <th>Metode</th>
                <th>Rekening</th>
                <th>Diproses</th>
            </tr>
        </thead>
        <tbody>
            @forelse($refunds as $o)
                <tr>
                    <td>{{ optional($o->refund_requested_at)->format('d/m/Y H:i') }}</td>
                    <td>{{ $o->order_code }}</td>
                    <td>{{ $o->customer->name ?? $o->customer_name }}</td>
                    <td>{{ $o->package->name ?? '-' }}</td>
                    <td class="num">Rp {{ number_format((float) ($o->refund_amount ?? 0), 0, ',', '.') }}</td>
                    <td>{{ ucfirst((string) $o->refund_status) }}</td>
                    <td>{{ $o->refund_method ?: '-' }}</td>
                    <td>{{ $o->refund_bank ?: '-' }} / {{ $o->refund_account_number ?: '-' }}</td>
                    <td>{{ optional($o->refund_processed_at)->format('d/m/Y H:i') ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center;padding:20px;color:#999;">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="total">
        Total Refund: Rp {{ number_format($refunds->sum(fn ($o) => (float) ($o->refund_amount ?? 0)), 0, ',', '.') }}
    </div>
</body>
</html>
