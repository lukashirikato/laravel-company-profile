<?php

namespace App\Filament\Pages;

use App\Services\TwoFactorService;
use Filament\Facades\Filament;
use Filament\Pages\Page;

class TwoFactorSettings extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-lock-closed';

    protected static ?string $navigationLabel = 'Keamanan 2FA';

    protected static ?string $title = 'Keamanan 2FA';

    protected static ?string $slug = 'keamanan-2fa';

    protected static ?string $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 80;

    protected static string $view = 'filament.pages.two-factor-settings';

    public ?string $setupSecret = null;

    public string $code = '';

    public string $disableCode = '';

    public array $recoveryCodes = [];

    public function mount(): void
    {
        abort_unless(auth('web')->user()?->isAdmin(), 403);
    }

    protected static function shouldRegisterNavigation(): bool
    {
        return auth('web')->user()?->isAdmin() ?? false;
    }

    public function startSetup(): void
    {
        $this->setupSecret = app(TwoFactorService::class)->generateSecret();
        $this->code = '';
        $this->recoveryCodes = [];
        $this->resetErrorBag();
    }

    public function cancelSetup(): void
    {
        $this->setupSecret = null;
        $this->code = '';
        $this->resetErrorBag();
    }

    public function confirm(): void
    {
        $user = auth('web')->user();

        if (! $user || ! $this->setupSecret) {
            $this->addError('code', 'Mulai pengaturan 2FA terlebih dahulu.');

            return;
        }

        $this->validate([
            'code' => ['required', 'string', 'max:32'],
        ]);

        $codes = app(TwoFactorService::class)->enable($user, $this->setupSecret, $this->code);

        if ($codes === []) {
            $this->addError('code', 'Kode verifikasi tidak valid. Coba lagi.');

            return;
        }

        $this->recoveryCodes = $codes;
        $this->setupSecret = null;
        $this->code = '';

        session()->put(app(TwoFactorService::class)->sessionKey($user), true);

        Filament::notify('success', '2FA aktif. Simpan recovery code di tempat aman.');
    }

    public function regenerateRecoveryCodes(): void
    {
        $user = auth('web')->user();

        if (! $user?->hasTwoFactorEnabled()) {
            return;
        }

        $this->recoveryCodes = app(TwoFactorService::class)->regenerateRecoveryCodes($user);

        Filament::notify('success', 'Recovery code baru dibuat. Code lama tidak berlaku.');
    }

    public function disable(): void
    {
        $user = auth('web')->user();

        if (! $user?->hasTwoFactorEnabled()) {
            return;
        }

        $this->validate([
            'disableCode' => ['required', 'string', 'max:32'],
        ]);

        if (! app(TwoFactorService::class)->verify($user, $this->disableCode)) {
            $this->addError('disableCode', 'Kode tidak valid. 2FA tidak dinonaktifkan.');

            return;
        }

        app(TwoFactorService::class)->disable($user);
        session()->forget(app(TwoFactorService::class)->sessionKey($user));

        $this->disableCode = '';
        $this->recoveryCodes = [];

        Filament::notify('success', '2FA dinonaktifkan.');
    }

    public function getQrUriProperty(): ?string
    {
        $user = auth('web')->user();

        if (! $user || ! $this->setupSecret) {
            return null;
        }

        return app(TwoFactorService::class)->otpauthUri($user, $this->setupSecret);
    }
}
