@extends('layouts.app')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
@endphp

<style>
    .refund-page { max-width: 720px; margin: 0 auto; padding: 24px 16px 64px; }
    .refund-card { background: #fff; border: 1px solid #eadfe4; border-radius: 18px; box-shadow: 0 12px 30px rgba(118, 38, 69, .08); padding: 24px; }
    .refund-title { font-size: 1.35rem; font-weight: 800; color: #762645; margin: 0 0 4px; }
    .refund-sub { color: #7c6b73; font-size: .92rem; margin: 0 0 20px; }
    .refund-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-bottom: 22px; }
    .refund-summary div { background: #fbf6f8; border-radius: 12px; padding: 12px 14px; }
    .refund-summary span { display: block; font-size: .74rem; text-transform: uppercase; letter-spacing: .04em; color: #9b8089; margin-bottom: 4px; }
    .refund-summary strong { color: #3d2b33; font-size: 1.02rem; }
    .refund-field { margin-bottom: 16px; }
    .refund-field label { display: block; font-weight: 700; color: #4a3540; font-size: .88rem; margin-bottom: 6px; }
    .refund-field input, .refund-field textarea, .refund-field select {
        width: 100%; border: 1px solid #dccbd3; border-radius: 10px; padding: 10px 12px;
        font-size: .95rem; color: #3d2b33; background: #fff; outline: none;
    }
    .refund-field input:focus, .refund-field textarea:focus, .refund-field select:focus { border-color: #b64d76; box-shadow: 0 0 0 3px rgba(182, 77, 118, .12); }
    .refund-actions { display: flex; gap: 12px; flex-wrap: wrap; margin-top: 8px; }
    .refund-btn { display: inline-flex; align-items: center; gap: 8px; border: 0; border-radius: 10px; padding: 11px 18px; font-weight: 700; font-size: .95rem; cursor: pointer; text-decoration: none; }
    .refund-btn--primary { background: #762645; color: #fff; }
    .refund-btn--ghost { background: #f3ecf0; color: #762645; }
    .refund-alert { border-radius: 10px; padding: 12px 14px; font-size: .9rem; margin-bottom: 16px; }
    .refund-alert--error { background: #fdecef; color: #9d2244; border: 1px solid #f6c9d4; }
    .refund-note { font-size: .82rem; color: #8a757e; margin-top: 14px; line-height: 1.5; }
</style>

<div class="refund-page">
    @include('partials.member-sidebar')

    <div class="refund-card">
        <h1 class="refund-title">Ajukan Refund Paket</h1>
        <p class="refund-sub">Isi data rekening tujuan. Admin akan meninjau sebelum dana dikembalikan.</p>

        @if($errors->any())
            <div class="refund-alert refund-alert--error">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="refund-summary">
            <div>
                <span>Paket</span>
                <strong>{{ $order->package->name ?? 'Paket' }}</strong>
            </div>
            <div>
                <span>Kode Order</span>
                <strong>#{{ $order->order_code }}</strong>
            </div>
            <div>
                <span>Total Dibayar</span>
                <strong>{{ $rp($paid) }}</strong>
            </div>
            <div>
                <span>Estimasi Refund (prorata)</span>
                <strong>{{ $rp($suggestion) }}</strong>
            </div>
        </div>

        <form method="POST" action="{{ route('member.packages.refund.submit', $order->id) }}">
            @csrf

            <div class="refund-field">
                <label for="refund_reason">Alasan Refund</label>
                <textarea id="refund_reason" name="refund_reason" rows="3" required maxlength="1000" placeholder="Contoh: tidak jadi mengikuti kelas karena pindah kota">{{ old('refund_reason') }}</textarea>
            </div>

            <div class="refund-field">
                <label for="refund_bank">Bank Tujuan</label>
                <select id="refund_bank" name="refund_bank" required>
                    <option value="" disabled {{ old('refund_bank') ? '' : 'selected' }}>Pilih bank</option>
                    @foreach(['BCA', 'BNI', 'BRI', 'Mandiri', 'BSI', 'CIMB Niaga', 'Permata', 'Lainnya'] as $bank)
                        <option value="{{ $bank }}" {{ old('refund_bank') === $bank ? 'selected' : '' }}>{{ $bank }}</option>
                    @endforeach
                </select>
            </div>

            <div class="refund-field">
                <label for="refund_account_name">Nama Pemilik Rekening</label>
                <input id="refund_account_name" name="refund_account_name" type="text" required maxlength="150" value="{{ old('refund_account_name') }}">
            </div>

            <div class="refund-field">
                <label for="refund_account_number">Nomor Rekening</label>
                <input id="refund_account_number" name="refund_account_number" type="text" required maxlength="50" value="{{ old('refund_account_number') }}">
            </div>

            <div class="refund-actions">
                <button type="submit" class="refund-btn refund-btn--primary">
                    <i class="fas fa-paper-plane"></i> Kirim Pengajuan
                </button>
                <a href="{{ route('member.packages.index') }}" class="refund-btn refund-btn--ghost">Batal</a>
            </div>

            <p class="refund-note">
                Nominal akhir ditentukan admin berdasarkan sisa kelas yang belum terpakai (prorata).
                Refund diproses manual ke rekening yang kamu isi.
            </p>
        </form>
    </div>
</div>
@endsection
