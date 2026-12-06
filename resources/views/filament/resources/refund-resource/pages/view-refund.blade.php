@php
    $order = $this->record;
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $statusLabel = fn ($s) => match ($s) {
        'requested' => 'Diajukan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'processed' => 'Selesai',
        default => $s ?: '-',
    };
    $events = $order->refundEvents()->oldest('created_at')->get();
    $paid = max(0, (int) $order->amount - (int) ($order->discount ?? 0));
@endphp

<x-filament::page>
    <style>
        .rf-wrap { font-family: 'Poppins', system-ui, sans-serif; color: #1c1c1c; }
        .rf-head { display: flex; flex-wrap: wrap; gap: 1rem; justify-content: space-between; align-items: flex-start; margin-bottom: 1.25rem; }
        .rf-title { margin: 0; font-size: 1.4rem; font-weight: 800; }
        .rf-sub { margin: .25rem 0 0; color: rgba(28,28,28,.6); font-size: .88rem; }
        .rf-badge { display: inline-flex; padding: .35rem .7rem; border-radius: 999px; font-size: .75rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; }
        .rf-badge.requested { background: #fff4dc; color: #9a6700; }
        .rf-badge.approved { background: #e0edff; color: #1d4ed8; }
        .rf-badge.rejected { background: #ffe4e6; color: #be123c; }
        .rf-badge.processed { background: #dcfce7; color: #15803d; }
        .rf-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem; margin-bottom: 1.25rem; }
        .rf-card { background: #fff; border: 1px solid #f4c9df; border-radius: 14px; padding: 1rem 1.15rem; box-shadow: 0 4px 14px rgba(122,43,74,.06); }
        .rf-label { font-size: .68rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: rgba(28,28,28,.5); margin: 0 0 .3rem; }
        .rf-value { font-size: .95rem; font-weight: 700; margin: 0; line-height: 1.45; word-break: break-word; }
        .rf-wide { grid-column: 1 / -1; }
        .rf-section-title { font-size: 1rem; font-weight: 800; margin: 1.5rem 0 .75rem; }
        .rf-table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #f4c9df; border-radius: 14px; overflow: hidden; font-size: .84rem; }
        .rf-table th { text-align: left; background: #fff7fb; font-size: .68rem; text-transform: uppercase; letter-spacing: .05em; color: rgba(28,28,28,.55); padding: .7rem .8rem; }
        .rf-table td { padding: .7rem .8rem; border-top: 1px solid #fbe4ef; vertical-align: top; }
        .rf-actions { display: flex; flex-wrap: wrap; gap: .6rem; margin-top: 1.25rem; }
        .rf-btn { display: inline-flex; align-items: center; gap: .4rem; padding: .55rem .9rem; border-radius: 10px; font-size: .82rem; font-weight: 700; text-decoration: none; background: #ee4e8b; color: #fff; }
        .rf-btn.secondary { background: #fff; color: #7a2b4a; border: 1px solid #f4c9df; }
        .rf-alert { margin: 1rem 0; padding: .8rem 1rem; border-radius: 12px; background: #fff4dc; color: #8a5a00; font-size: .84rem; }
        .rf-proof { max-width: 100%; border-radius: 12px; border: 1px solid #f4c9df; }
    </style>

    <div class="rf-wrap">
        <div class="rf-head">
            <div>
                <h1 class="rf-title">Refund {{ $order->order_code }}</h1>
                <p class="rf-sub">{{ $order->customer_name }} · {{ $order->package->name ?? '-' }}</p>
            </div>
            <span class="rf-badge {{ $order->refund_status }}">{{ $statusLabel($order->refund_status) }}</span>
        </div>

        @if ($order->refund_status === 'approved')
            <div class="rf-alert">Refund sudah disetujui. Lanjutkan transfer dari daftar refund, lalu isi bukti dan referensi.</div>
        @endif

        <div class="rf-grid">
            <div class="rf-card">
                <p class="rf-label">Nominal Dibayar</p>
                <p class="rf-value">{{ $rp($paid) }}</p>
            </div>
            <div class="rf-card">
                <p class="rf-label">Nominal Refund</p>
                <p class="rf-value">{{ $rp($order->refund_amount ?? 0) }}</p>
            </div>
            <div class="rf-card">
                <p class="rf-label">Usulan Prorata</p>
                <p class="rf-value">{{ $rp($order->refund_suggested_amount ?? 0) }}</p>
            </div>
            <div class="rf-card">
                <p class="rf-label">Diajukan</p>
                <p class="rf-value">{{ optional($order->refund_requested_at)->format('d M Y H:i') ?? '-' }}</p>
                <p class="rf-sub">oleh {{ $order->refund_requested_by ?: '-' }}</p>
            </div>
            <div class="rf-card">
                <p class="rf-label">Disetujui</p>
                <p class="rf-value">{{ optional($order->refund_approved_at)->format('d M Y H:i') ?? '-' }}</p>
                <p class="rf-sub">oleh {{ $order->refund_approved_by ?: '-' }}</p>
            </div>
            <div class="rf-card">
                <p class="rf-label">Diproses</p>
                <p class="rf-value">{{ optional($order->refund_processed_at)->format('d M Y H:i') ?? '-' }}</p>
                <p class="rf-sub">oleh {{ $order->refund_processed_by ?: '-' }}</p>
            </div>
            <div class="rf-card">
                <p class="rf-label">Metode</p>
                <p class="rf-value">{{ $order->refund_method ?: '-' }}</p>
            </div>
            <div class="rf-card">
                <p class="rf-label">Referensi Transfer</p>
                <p class="rf-value">{{ $order->refund_reference ?: '-' }}</p>
            </div>
            <div class="rf-card rf-wide">
                <p class="rf-label">Rekening Tujuan</p>
                <p class="rf-value">
                    {{ $order->refund_bank ?: '-' }} · {{ $order->refund_account_number ?: '-' }}<br>
                    a/n {{ $order->refund_account_name ?: '-' }}
                </p>
            </div>
            <div class="rf-card rf-wide">
                <p class="rf-label">Alasan Refund</p>
                <p class="rf-value" style="white-space: pre-line;">{{ $order->refund_reason ?: '-' }}</p>
            </div>
            <div class="rf-card rf-wide">
                <p class="rf-label">Catatan Admin</p>
                <p class="rf-value" style="white-space: pre-line;">{{ $order->refund_notes ?: '-' }}</p>
            </div>
        </div>

        @if ($order->refund_proof)
            <div class="rf-card">
                <p class="rf-label">Bukti Transfer</p>
                <p class="rf-value">
                    <a class="rf-btn secondary" href="{{ route('admin.refund.proof', $order) }}" target="_blank" rel="noopener">Buka bukti</a>
                </p>
            </div>
        @endif

        @if ($order->refund_reverted_at)
            <div class="rf-alert">
                Proses refund pernah dikoreksi pada {{ $order->refund_reverted_at->format('d M Y H:i') }}.
                Status order dipulihkan ke <strong>{{ $order->refund_previous_status ?: '-' }}</strong>.
            </div>
        @endif

        <h2 class="rf-section-title">Riwayat Refund</h2>

        <table class="rf-table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Aksi</th>
                    <th>Status</th>
                    <th>Nominal</th>
                    <th>Aktor</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($events as $event)
                    <tr>
                        <td>{{ $event->created_at?->format('d M Y H:i') }}</td>
                        <td>{{ ucfirst($event->action) }}</td>
                        <td>{{ $event->from_status ? $statusLabel($event->from_status) . ' → ' : '' }}{{ $statusLabel($event->to_status) }}</td>
                        <td>{{ $rp($event->amount ?? 0) }}</td>
                        <td>{{ $event->actor ?: '-' }}</td>
                        <td style="white-space: pre-line;">{{ $event->notes ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">Belum ada riwayat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="rf-actions">
            <a class="rf-btn secondary" href="{{ \App\Filament\Resources\RefundResource::getUrl('index') }}">Kembali ke daftar refund</a>
            <a class="rf-btn secondary" href="{{ \App\Filament\Resources\OrderResource::getUrl('index') }}">Buka daftar order</a>
        </div>
    </div>
</x-filament::page>
