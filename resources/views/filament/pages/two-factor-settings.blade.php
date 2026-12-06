@php
    $user = auth('web')->user();
    $enabled = $user?->hasTwoFactorEnabled();
@endphp

<x-filament::page>
    <style>
        .tf-wrap { font-family: 'Poppins', system-ui, sans-serif; color: #1c1c1c; max-width: 860px; }
        .tf-card { background: #fff; border: 1px solid #f4c9df; border-radius: 16px; padding: 1.25rem 1.35rem; box-shadow: 0 6px 18px rgba(122,43,74,.07); margin-bottom: 1rem; }
        .tf-title { margin: 0 0 .35rem; font-size: 1.15rem; font-weight: 800; color: #7a2b4a; }
        .tf-text { margin: 0 0 1rem; font-size: .88rem; line-height: 1.6; color: rgba(28,28,28,.68); }
        .tf-label { display: block; font-size: .7rem; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; color: rgba(28,28,28,.5); margin: 0 0 .35rem; }
        .tf-input { width: 100%; max-width: 280px; padding: .65rem .75rem; border: 1px solid #f4c9df; border-radius: 10px; font-size: .95rem; letter-spacing: .1em; text-align: center; font-weight: 700; }
        .tf-input:focus { outline: 2px solid #ee4e8b33; border-color: #ee4e8b; }
        .tf-btn { display: inline-flex; align-items: center; gap: .4rem; background: #ee4e8b; color: #fff; border: 0; border-radius: 10px; padding: .6rem .95rem; font-size: .84rem; font-weight: 800; cursor: pointer; margin-top: .25rem; }
        .tf-btn:hover { background: #d83d78; }
        .tf-btn.secondary { background: #fff; color: #7a2b4a; border: 1px solid #f4c9df; }
        .tf-btn.danger { background: #be123c; }
        .tf-actions { display: flex; flex-wrap: wrap; gap: .55rem; margin-top: .75rem; }
        .tf-secret { margin: .8rem 0; padding: .8rem .9rem; border-radius: 10px; background: #fff7fb; border: 1px dashed #f4c9df; font-family: ui-monospace, SFMono-Regular, Consolas, monospace; font-size: .95rem; font-weight: 800; letter-spacing: .12em; word-break: break-all; }
        .tf-uri { margin: .5rem 0 0; padding: .7rem .8rem; border-radius: 10px; background: #f8fafc; color: #334155; font-family: ui-monospace, SFMono-Regular, Consolas, monospace; font-size: .7rem; word-break: break-all; }
        .tf-codes { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: .5rem; margin-top: .75rem; }
        .tf-code { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: .45rem .55rem; font-family: ui-monospace, SFMono-Regular, Consolas, monospace; font-size: .8rem; font-weight: 700; text-align: center; letter-spacing: .08em; }
        .tf-alert { margin: .75rem 0; padding: .7rem .85rem; border-radius: 10px; background: #fff4dc; color: #8a5a00; font-size: .82rem; }
        .tf-error { margin: .5rem 0 0; padding: .55rem .7rem; border-radius: 8px; background: #ffe4e6; color: #be123c; font-size: .8rem; }
        .tf-ok { display: inline-flex; align-items: center; gap: .35rem; padding: .3rem .65rem; border-radius: 999px; background: #dcfce7; color: #15803d; font-size: .72rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; }
        .tf-off { display: inline-flex; align-items: center; gap: .35rem; padding: .3rem .65rem; border-radius: 999px; background: #f1f5f9; color: #475569; font-size: .72rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; }
    </style>

    <div class="tf-wrap">
        <div class="tf-card">
            <h1 class="tf-title">Autentikasi Dua Faktor (2FA)</h1>
            <p class="tf-text">
                Lindungi akun admin dengan kode 6 digit dari aplikasi authenticator (Google Authenticator, Microsoft Authenticator, Authy, 1Password, dan sejenisnya).
            </p>

            @if ($enabled)
                <span class="tf-ok">2FA aktif</span>
                <p class="tf-text" style="margin-top:.75rem;">
                    Aktif sejak {{ optional($user->two_factor_confirmed_at)->format('d M Y H:i') }}.
                    Setiap login admin akan meminta kode 2FA.
                </p>
            @else
                <span class="tf-off">2FA belum aktif</span>
                <p class="tf-text" style="margin-top:.75rem;">
                    Kami sangat menyarankan semua owner dan admin mengaktifkan 2FA.
                </p>
            @endif
        </div>

        @if ($recoveryCodes !== [])
            <div class="tf-card">
                <h2 class="tf-title">Recovery Code</h2>
                <div class="tf-alert">
                    Simpan code ini sekarang. Setiap code hanya bisa dipakai sekali. Code tidak akan ditampilkan lagi setelah halaman ditutup.
                </div>
                <div class="tf-codes">
                    @foreach ($recoveryCodes as $recoveryCode)
                        <div class="tf-code">{{ $recoveryCode }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        @if (! $enabled)
            @if (! $setupSecret)
                <div class="tf-card">
                    <h2 class="tf-title">Aktifkan 2FA</h2>
                    <p class="tf-text">Klik tombol di bawah untuk membuat secret baru. Secret hanya ditampilkan sekali.</p>
                    <button type="button" class="tf-btn" wire:click="startSetup">Mulai pengaturan</button>
                </div>
            @else
                <div class="tf-card">
                    <h2 class="tf-title">Scan / masukkan secret</h2>
                    <p class="tf-text">
                        Buka aplikasi authenticator, pilih tambah akun, lalu masukkan secret manual ini:
                    </p>
                    <div class="tf-secret">{{ $setupSecret }}</div>
                    <p class="tf-text" style="margin-bottom:.15rem;">Atau gunakan URI otpauth berikut:</p>
                    <div class="tf-uri">{{ $this->qrUri }}</div>

                    <form wire:submit.prevent="confirm" style="margin-top:1rem;">
                        <label class="tf-label" for="tf-code">Kode 6 digit dari authenticator</label>
                        <input id="tf-code" type="text" class="tf-input" wire:model.defer="code" inputmode="numeric" autocomplete="one-time-code" placeholder="000000">

                        @error('code')
                            <div class="tf-error">{{ $message }}</div>
                        @enderror

                        <div class="tf-actions">
                            <button type="submit" class="tf-btn">Verifikasi & aktifkan</button>
                            <button type="button" class="tf-btn secondary" wire:click="cancelSetup">Batal</button>
                        </div>
                    </form>
                </div>
            @endif
        @else
            <div class="tf-card">
                <h2 class="tf-title">Recovery Code</h2>
                <p class="tf-text">Buat ulang recovery code jika code lama hilang atau sudah terpakai.</p>
                <button type="button" class="tf-btn secondary" wire:click="regenerateRecoveryCodes">Buat ulang recovery code</button>
            </div>

            <div class="tf-card">
                <h2 class="tf-title">Nonaktifkan 2FA</h2>
                <p class="tf-text">Masukkan kode 2FA aktif untuk menonaktifkan. Tindakan ini mengurangi keamanan akun.</p>

                <form wire:submit.prevent="disable">
                    <label class="tf-label" for="tf-disable-code">Kode 2FA</label>
                    <input id="tf-disable-code" type="text" class="tf-input" wire:model.defer="disableCode" inputmode="numeric" autocomplete="one-time-code" placeholder="000000">

                    @error('disableCode')
                        <div class="tf-error">{{ $message }}</div>
                    @enderror

                    <div class="tf-actions">
                        <button type="submit" class="tf-btn danger">Nonaktifkan 2FA</button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-filament::page>
