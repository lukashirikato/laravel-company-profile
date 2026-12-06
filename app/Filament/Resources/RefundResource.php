<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RefundResource\Pages;
use App\Models\Order;
use App\Services\RefundService;
use App\Support\UserPermission;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Resources\Table;
use Filament\Tables;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class RefundResource extends BaseResource
{
    protected static ?string $model = Order::class;

    protected static ?string $permissionModule = 'refunds';

    protected static ?string $navigationIcon = 'heroicon-o-refresh';

    protected static ?string $navigationLabel = 'Refund';

    protected static ?string $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'refunds';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereNotNull('refund_status')
            ->with(['customer', 'package']);
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::canViewAny()) {
            return null;
        }

        $count = static::getModel()::query()
            ->whereIn('refund_status', [RefundService::STATUS_REQUESTED, RefundService::STATUS_APPROVED])
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order_code')
                    ->label('Order')
                    ->searchable()
                    ->sortable()
                    ->url(fn (Order $record) => static::getUrl('view', ['record' => $record])),

                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Member')
                    ->searchable()
                    ->limit(28),

                Tables\Columns\TextColumn::make('package.name')
                    ->label('Paket')
                    ->limit(28),

                Tables\Columns\TextColumn::make('refund_amount')
                    ->label('Nominal Refund')
                    ->money('IDR', true)
                    ->sortable(),

                Tables\Columns\TextColumn::make('refund_status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        RefundService::STATUS_REQUESTED => 'Diajukan',
                        RefundService::STATUS_APPROVED => 'Disetujui',
                        RefundService::STATUS_REJECTED => 'Ditolak',
                        RefundService::STATUS_PROCESSED => 'Selesai',
                        default => $state ?: '-',
                    })
                    ->color(fn (?string $state) => match ($state) {
                        RefundService::STATUS_REQUESTED => 'warning',
                        RefundService::STATUS_APPROVED => 'primary',
                        RefundService::STATUS_REJECTED => 'danger',
                        RefundService::STATUS_PROCESSED => 'success',
                        default => 'secondary',
                    }),

                Tables\Columns\TextColumn::make('aging')
                    ->label('Umur')
                    ->getStateUsing(function (Order $record) {
                        $days = app(RefundService::class)->agingDays($record);

                        if ($days === null) {
                            return '-';
                        }

                        return app(RefundService::class)->isOverdue($record)
                            ? $days . ' hari (overdue)'
                            : $days . ' hari';
                    })
                    ->color(fn ($state) => is_string($state) && str_contains($state, 'overdue') ? 'danger' : 'secondary'),

                Tables\Columns\TextColumn::make('refund_requested_at')
                    ->label('Diajukan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('refund_method')
                    ->label('Metode')
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'bank_transfer' => 'Transfer Bank',
                        'cash' => 'Tunai',
                        'ewallet' => 'E-Wallet',
                        default => $state ?: '-',
                    }),

                Tables\Columns\TextColumn::make('refund_proof')
                    ->label('Bukti')
                    ->formatStateUsing(fn ($state) => filled($state) ? 'Lihat bukti' : '-')
                    ->url(fn (Order $record) => filled($record->refund_proof) ? route('admin.refund.proof', $record) : null)
                    ->openUrlInNewTab(),
            ])
            ->filters([
                SelectFilter::make('refund_status')
                    ->label('Status Refund')
                    ->options([
                        RefundService::STATUS_REQUESTED => 'Diajukan',
                        RefundService::STATUS_APPROVED => 'Disetujui',
                        RefundService::STATUS_REJECTED => 'Ditolak',
                        RefundService::STATUS_PROCESSED => 'Selesai',
                    ]),

                Filter::make('overdue')
                    ->label('Melewati SLA')
                    ->query(function (Builder $query) {
                        $cutoff = now()->subDays(app(RefundService::class)->slaDays());

                        return $query
                            ->whereIn('refund_status', [RefundService::STATUS_REQUESTED, RefundService::STATUS_APPROVED])
                            ->where('refund_requested_at', '<=', $cutoff);
                    }),

                Filter::make('refund_requested_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Diajukan dari'),
                        Forms\Components\DatePicker::make('to')->label('Diajukan sampai'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $query, $date) => $query->whereDate('refund_requested_at', '>=', $date))
                            ->when($data['to'] ?? null, fn (Builder $query, $date) => $query->whereDate('refund_requested_at', '<=', $date));
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),

                Tables\Actions\Action::make('approve')
                    ->label('Setujui')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Order $record) => $record->refund_status === RefundService::STATUS_REQUESTED
                        && static::canEdit($record))
                    ->form([
                        Forms\Components\TextInput::make('refund_amount')
                            ->label('Nominal Disetujui (Rp)')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->default(fn (Order $record) => (int) ($record->refund_amount ?? $record->refund_suggested_amount ?? 0)),
                        Forms\Components\Textarea::make('refund_notes')
                            ->label('Catatan Admin')
                            ->rows(3),
                    ])
                    ->action(function (Order $record, array $data) {
                        static::runRefundAction(function () use ($record, $data) {
                            app(RefundService::class)->approve(
                                $record,
                                (int) $data['refund_amount'],
                                $data['refund_notes'] ?? null,
                                Filament::auth()->user()?->name ?? 'admin'
                            );
                        }, "Refund {$record->order_code} disetujui.");
                    })
                    ->requiresConfirmation(),

                Tables\Actions\Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Order $record) => in_array($record->refund_status, [RefundService::STATUS_REQUESTED, RefundService::STATUS_APPROVED], true)
                        && static::canEdit($record))
                    ->form([
                        Forms\Components\Textarea::make('refund_notes')
                            ->label('Alasan Penolakan')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (Order $record, array $data) {
                        static::runRefundAction(function () use ($record, $data) {
                            app(RefundService::class)->reject(
                                $record,
                                $data['refund_notes'],
                                Filament::auth()->user()?->name ?? 'admin'
                            );
                        }, "Refund {$record->order_code} ditolak.");
                    })
                    ->requiresConfirmation(),

                Tables\Actions\Action::make('process')
                    ->label('Proses Transfer')
                    ->icon('heroicon-o-credit-card')
                    ->color('primary')
                    ->visible(fn (Order $record) => $record->refund_status === RefundService::STATUS_APPROVED
                        && static::moduleAllows('process'))
                    ->form([
                        Forms\Components\Select::make('refund_method')
                            ->label('Metode Transfer')
                            ->options([
                                'bank_transfer' => 'Transfer Bank',
                                'cash' => 'Tunai',
                                'ewallet' => 'E-Wallet',
                            ])
                            ->default('bank_transfer')
                            ->required(),
                        Forms\Components\TextInput::make('refund_reference')
                            ->label('No. Referensi / Bukti Transfer')
                            ->maxLength(150),
                        Forms\Components\FileUpload::make('refund_proof')
                            ->label('Upload Bukti Transfer')
                            ->disk('public')
                            ->directory('refund-proofs')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf']),
                        Forms\Components\Textarea::make('refund_notes')
                            ->label('Catatan')
                            ->rows(2),
                    ])
                    ->action(function (Order $record, array $data) {
                        static::runRefundAction(function () use ($record, $data) {
                            app(RefundService::class)->process(
                                $record,
                                $data,
                                Filament::auth()->user()?->name ?? 'admin'
                            );
                        }, "Refund {$record->order_code} selesai diproses.");
                    })
                    ->requiresConfirmation()
                    ->modalSubheading('Pastikan dana sudah ditransfer. Paket akan ditutup, booking aktif dibatalkan, dan pengeluaran dicatat.'),

                Tables\Actions\Action::make('revert')
                    ->label('Koreksi Proses')
                    ->icon('heroicon-o-reply')
                    ->color('warning')
                    ->visible(fn (Order $record) => app(RefundService::class)->canRevert($record)
                        && static::moduleAllows('revert'))
                    ->form([
                        Forms\Components\Textarea::make('reason')
                            ->label('Alasan Koreksi')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (Order $record, array $data) {
                        static::runRefundAction(function () use ($record, $data) {
                            app(RefundService::class)->revertProcessed(
                                $record,
                                $data['reason'],
                                Filament::auth()->user()?->name ?? 'admin'
                            );
                        }, "Proses refund {$record->order_code} dikoreksi.");
                    })
                    ->requiresConfirmation()
                    ->modalSubheading('Order, kuota, booking, dan expense refund akan dipulihkan. Refund kembali ke status disetujui.'),

                Tables\Actions\Action::make('downloadProof')
                    ->label('Bukti')
                    ->icon('heroicon-o-paper-clip')
                    ->color('secondary')
                    ->visible(fn (Order $record) => filled($record->refund_proof))
                    ->url(fn (Order $record) => route('admin.refund.proof', $record))
                    ->openUrlInNewTab(),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('approveBulk')
                    ->label('Setujui Terpilih')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn () => auth('web')->user()?->hasPermission(UserPermission::REFUNDS_EDIT))
                    ->action(function (Collection $records) {
                        $count = 0;
                        $failed = 0;

                        foreach ($records as $record) {
                            if ($record->refund_status !== RefundService::STATUS_REQUESTED) {
                                $failed++;
                                continue;
                            }

                            try {
                                app(RefundService::class)->approve(
                                    $record,
                                    (int) ($record->refund_amount ?? $record->refund_suggested_amount ?? 0),
                                    'Disetujui massal oleh admin.',
                                    Filament::auth()->user()?->name ?? 'admin'
                                );
                                $count++;
                            } catch (\Throwable $e) {
                                $failed++;
                            }
                        }

                        Filament::notify(
                            $failed > 0 ? 'warning' : 'success',
                            "{$count} refund disetujui." . ($failed > 0 ? " {$failed} dilewati." : '')
                        );
                    })
                    ->deselectRecordsAfterCompletion()
                    ->requiresConfirmation()
                    ->modalSubheading('Nominal yang dipakai adalah nominal pengajuan / prorata. Pastikan sudah sesuai sebelum melanjutkan.'),
            ])
            ->defaultSort('refund_requested_at', 'asc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRefunds::route('/'),
            'view' => Pages\ViewRefund::route('/{record}'),
        ];
    }

    protected static function runRefundAction(callable $callback, string $successMessage): void
    {
        try {
            $callback();
            Filament::notify('success', $successMessage);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Filament::notify('danger', collect($e->errors())->flatten()->first() ?: $e->getMessage());
        } catch (\Throwable $e) {
            Filament::notify('danger', 'Gagal memproses refund: ' . $e->getMessage());
        }
    }
}
