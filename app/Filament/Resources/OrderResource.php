<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Resources\OrderResource\RelationManagers;
use App\Models\Order;
use App\Support\UserPermission;
use Filament\Forms;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class OrderResource extends BaseResource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';
    
    protected static ?string $navigationLabel = 'Orders';
    
    protected static ?string $navigationGroup = 'Sales';

    // ✅ Eager load relationships untuk mencegah N+1 queries
    protected static ?string $recordTitleAttribute = 'order_code';

    public static function getEloquentQuery(): Builder
    {
        // Eager load commonly-used relations and apply sensible default ordering.
        // Keep the query lightweight and compatible with Filament's pagination.
        return parent::getEloquentQuery()
            ->with(['customer:id,name', 'package:id,name'])
            ->select('orders.*')
            ->latest('created_at');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Customer Information')
                    ->schema([
                        Forms\Components\Select::make('customer_id')
                            ->relationship('customer', 'name')
                            ->required()
                            ->searchable()
                            ->label('Customer'),
                        
                        Forms\Components\TextInput::make('customer_name')
                            ->required()
                            ->label('Customer Name'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Order Details')
                    ->schema([
                        Forms\Components\TextInput::make('order_code')
                            ->required()
                            ->unique(ignorable: fn ($record) => $record)
                            ->default(fn () => 'ORD-' . strtoupper(uniqid()))
                            ->label('Order Code')
                            ->disabled(fn ($record = null) => filled($record)),
                        
                        // Avoid preloading all package options (can be large).
                        // Relationship remains searchable so admin can type to find.
                        Forms\Components\Select::make('package_id')
                            ->relationship('package', 'name')
                            ->searchable()
                            ->required()
                            ->label('Package'),
                        
                        // ✅ FIXED: Hapus selected_class_id yang tidak punya options
                        // Bisa ditambahkan relasi ke ClassModel bila diperlukan di future
                        
                        Forms\Components\TextInput::make('amount')
                            ->required()
                            ->numeric()
                            ->prefix('Rp')
                            ->label('Amount'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Payment & Discount')
                    ->schema([
                        Forms\Components\Select::make('payment_type')
                            ->options([
                                'qris' => 'QRIS / GoPay / ShopeePay',
                                'gopay' => 'GoPay',
                                'shopeepay' => 'ShopeePay',
                                'bca_va' => 'BCA Virtual Account',
                                'bni_va' => 'BNI Virtual Account',
                                'bri_va' => 'BRI Virtual Account',
                                'mandiri_bill' => 'Mandiri Bill Payment',
                                'permata_va' => 'Permata VA',
                                'bank_transfer' => 'Bank Transfer (Other)',
                                'credit_card' => 'Credit Card',
                                'cstore' => 'Indomaret / Alfamart',
                                'cash' => 'Cash',
                            ])
                            ->searchable()
                            ->nullable()
                            ->label('Payment Method'),
                        
                        Forms\Components\TextInput::make('voucher_code')
                            ->label('Voucher Code')
                            ->helperText('Enter voucher code if applicable'),
                        
                        Forms\Components\TextInput::make('discount')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->label('Discount'),
                    ])
                    ->columns(3),

                Forms\Components\Section::make('Additional Info')
                    ->schema([
                        Forms\Components\Toggle::make('quota_applied')
                            ->label('Quota Applied')
                            ->default(false),
                        
                        Forms\Components\TextInput::make('transaction_id')
                            ->label('Transaction ID'),
                        
                        Forms\Components\Select::make('status')
                            ->options([
                                'pending' => 'Pending',
                                'processing' => 'Processing',
                                'completed' => 'Completed',
                                'cancelled' => 'Cancelled',
                                'paid' => 'Paid',
                            ])
                            ->required()
                            ->default('pending')
                            ->label('Status'),
                        
                        Forms\Components\DateTimePicker::make('expired_at')
                            ->label('Expired At'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Quota & Classes')
                    ->description('Kelola sisa kuota check-in dan sisa kelas booking untuk member')
                    ->schema([
                        Forms\Components\TextInput::make('remaining_classes')
                            ->label('Classes Remaining (Booking)')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->helperText('Sisa kelas yang bisa di-booking oleh member. Tambahkan jika member cancel/gagal book.'),

                        Forms\Components\TextInput::make('remaining_quota')
                            ->label('Remaining Quota (Check-in)')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->helperText('Sisa kuota check-in/check-out member.'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order_code')
                    ->searchable()
                    ->sortable()
                    ->label('Order Code')
                    ->weight('bold'),
                
                Tables\Columns\TextColumn::make('customer.name')
                    ->searchable()
                    ->sortable()
                    ->label('Customer'),
                
                Tables\Columns\TextColumn::make('package.name')
                    ->searchable()
                    ->sortable()
                    ->label('Package'),
                
                Tables\Columns\TextColumn::make('amount')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => 'Rp' . number_format($state, 0, ',', '.'))
                    ->label('Amount'),
                
                Tables\Columns\TextColumn::make('discount')
                    ->formatStateUsing(fn ($state) => 'Rp' . number_format($state ?? 0, 0, ',', '.'))
                    ->label('Discount'),

                Tables\Columns\BadgeColumn::make('remaining_classes')
                    ->label('Classes')
                    ->colors([
                        'success' => fn ($state) => $state > 3,
                        'warning' => fn ($state) => $state > 0 && $state <= 3,
                        'danger' => fn ($state) => $state <= 0,
                    ])
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('remaining_quota')
                    ->label('Quota')
                    ->colors([
                        'success' => fn ($state) => $state > 3,
                        'warning' => fn ($state) => $state > 0 && $state <= 3,
                        'danger' => fn ($state) => $state <= 0,
                    ])
                    ->sortable(),
                
                Tables\Columns\BadgeColumn::make('payment_type')
                    ->label('Payment Method')
                    ->formatStateUsing(fn ($state) => match (strtolower((string) $state)) {
                        'qris' => 'QRIS',
                        'gopay' => 'GoPay',
                        'shopeepay' => 'ShopeePay',
                        'bca_va' => 'BCA VA',
                        'bni_va' => 'BNI VA',
                        'bri_va' => 'BRI VA',
                        'mandiri_bill' => 'Mandiri Bill',
                        'permata_va' => 'Permata VA',
                        'bank_transfer' => 'Bank Transfer',
                        'credit_card' => 'Credit Card',
                        'cstore', 'indomaret', 'alfamart' => 'Retail Store',
                        'cash' => 'Cash',
                        default => strtoupper(str_replace('_', ' ', $state ?: 'Pending Method')),
                    })
                    ->colors([
                        'success' => fn ($state) => in_array(strtolower((string) $state), ['qris', 'gopay', 'shopeepay']),
                        'warning' => fn ($state) => str_contains(strtolower((string) $state), 'va') || str_contains(strtolower((string) $state), 'bank') || str_contains(strtolower((string) $state), 'bill'),
                        'info' => fn ($state) => in_array(strtolower((string) $state), ['cash', 'credit_card', 'cstore', 'indomaret', 'alfamart']),
                        'secondary' => fn ($state) => empty($state),
                    ]),
                
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'warning' => 'pending',
                        'info' => 'processing',
                        'success' => ['completed', 'paid'],
                        'danger' => 'cancelled',
                        'secondary' => 'refunded',
                    ])
                    ->label('Status'),

                Tables\Columns\BadgeColumn::make('refund_status')
                    ->label('Refund')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'requested' => 'Diajukan',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        'processed' => 'Selesai',
                        default => '-',
                    })
                    ->colors([
                        'warning' => 'requested',
                        'info' => 'approved',
                        'danger' => 'rejected',
                        'success' => 'processed',
                    ]),
                
                Tables\Columns\TextColumn::make('expired_at')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->label('Expired'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'processing' => 'Processing',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                        'paid' => 'Paid',
                        'refunded' => 'Refunded',
                    ])
                    ->label('Status'),

                Tables\Filters\SelectFilter::make('refund_status')
                    ->label('Status Refund')
                    ->options([
                        'requested' => 'Diajukan',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        'processed' => 'Selesai',
                    ]),
                
                Tables\Filters\SelectFilter::make('payment_type')
                    ->label('Payment Method')
                    ->options([
                        'qris' => 'QRIS',
                        'gopay' => 'GoPay',
                        'shopeepay' => 'ShopeePay',
                        'bca_va' => 'BCA Virtual Account',
                        'bni_va' => 'BNI Virtual Account',
                        'bri_va' => 'BRI Virtual Account',
                        'mandiri_bill' => 'Mandiri Bill',
                        'permata_va' => 'Permata VA',
                        'bank_transfer' => 'Bank Transfer',
                        'credit_card' => 'Credit Card',
                        'cstore' => 'Convenience Store',
                        'cash' => 'Cash',
                    ]),
                
                Tables\Filters\TernaryFilter::make('quota_applied')
                    ->label('Quota Applied'),

                Tables\Filters\SelectFilter::make('package_id')
                    ->label('Paket')
                    ->relationship('package', 'name')
                    ->searchable(),

                Tables\Filters\Filter::make('created_at')
                    ->label('Rentang Tanggal')
                    ->form([
                        Forms\Components\DatePicker::make('from')
                            ->label('Dari Tanggal'),
                        Forms\Components\DatePicker::make('until')
                            ->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('orders.created_at', '>=', $d))
                            ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate('orders.created_at', '<=', $d));
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('sync_midtrans')
                    ->label('Sync Midtrans')
                    ->icon('heroicon-o-refresh')
                    ->color('info')
                    ->action(function ($record) {
                        try {
                            app(\App\Http\Controllers\CheckoutController::class)->status($record->order_code);
                            $record->refresh();
                            \Filament\Facades\Filament::notify('success', "Order {$record->order_code} disinkronkan. Status: {$record->status}");
                        } catch (\Exception $e) {
                            \Filament\Facades\Filament::notify('danger', "Gagal sync Midtrans: " . $e->getMessage());
                        }
                    }),
                Tables\Actions\Action::make('mark_paid')
                    ->label('Konfirmasi Lunas')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record) => in_array($record->status, ['pending', 'processing', 'failed']))
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Pembayaran Lunas')
                    ->modalSubheading('Tindakan ini akan mengonfirmasi order sebagai LUNAS (paid) dan otomatis menambahkan sisa kuota & kelas ke akun member.')
                    ->action(function ($record) {
                        try {
                            $record->update([
                                'status' => 'paid',
                                'payment_type' => $record->payment_type ?? 'transfer',
                            ]);

                            $transaction = \App\Models\Transaction::where('order_id', $record->id)
                                ->orWhere('transaction_id', $record->order_code)
                                ->first();

                            if ($transaction) {
                                $transaction->update([
                                    'status' => 'success',
                                    'payment_type' => $record->payment_type ?? 'transfer',
                                ]);
                            }

                            if ($record->package) {
                                $packageQuota = (int) ($record->package->quota ?? 0);
                                $record->update([
                                    'remaining_quota' => $packageQuota,
                                    'remaining_classes' => $packageQuota,
                                    'total_quota' => $packageQuota,
                                    'total_classes' => $packageQuota,
                                    'quota_applied' => true,
                                ]);

                                if ($record->customer) {
                                    $record->customer->update([
                                        'package_id' => $record->package_id,
                                        'quota' => $record->customer->quota + $packageQuota,
                                    ]);
                                }
                            }

                            \Filament\Facades\Filament::notify('success', "Order {$record->order_code} berhasil dikonfirmasi LUNAS dan kuota telah diaktifkan!");
                        } catch (\Exception $e) {
                            \Filament\Facades\Filament::notify('danger', "Gagal mengonfirmasi lunas: " . $e->getMessage());
                        }
                    }),
                Tables\Actions\Action::make('adjust_classes')
                    ->label('Adjust Classes')
                    ->icon('heroicon-o-adjustments')
                    ->color('warning')
                    ->form([
                        Forms\Components\TextInput::make('remaining_classes')
                            ->label('Classes Remaining (Booking)')
                            ->numeric()
                            ->required()
                            ->default(fn ($record) => $record->remaining_classes)
                            ->minValue(0)
                            ->helperText('Ubah jumlah sisa kelas yang bisa di-booking member.'),
                        Forms\Components\TextInput::make('remaining_quota')
                            ->label('Remaining Quota (Check-in)')
                            ->numeric()
                            ->required()
                            ->default(fn ($record) => $record->remaining_quota)
                            ->minValue(0)
                            ->helperText('Ubah jumlah sisa kuota check-in member.'),
                        Forms\Components\Textarea::make('reason')
                            ->label('Alasan Perubahan')
                            ->placeholder('Contoh: Member gagal booking, cancel class, dll.')
                            ->required(),
                    ])
                    ->action(function ($record, array $data) {
                        $record->update([
                            'remaining_classes' => $data['remaining_classes'],
                            'remaining_quota' => $data['remaining_quota'],
                        ]);

                        \Filament\Facades\Filament::notify('success', 'Classes & Quota berhasil diperbarui untuk order ' . $record->order_code);
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Adjust Classes & Quota')
                    ->modalSubheading('Perubahan ini akan langsung mempengaruhi kemampuan member untuk booking kelas dan check-in.'),
                Tables\Actions\Action::make('refund_request')
                    ->label('Ajukan Refund')
                    ->icon('heroicon-o-cash')
                    ->color('warning')
                    ->visible(fn ($record) => app(\App\Services\RefundService::class)->canRequest($record)
                        && \Filament\Facades\Filament::auth()->user()?->hasPermission(UserPermission::ORDERS_EDIT))
                    ->form([
                        Forms\Components\Textarea::make('refund_reason')
                            ->label('Alasan Refund')
                            ->required()
                            ->rows(3),
                        Forms\Components\Select::make('refund_bank')
                            ->label('Bank Tujuan')
                            ->options([
                                'BCA' => 'BCA',
                                'BNI' => 'BNI',
                                'BRI' => 'BRI',
                                'Mandiri' => 'Mandiri',
                                'BSI' => 'BSI',
                                'CIMB Niaga' => 'CIMB Niaga',
                                'Permata' => 'Permata',
                                'Lainnya' => 'Lainnya',
                            ])
                            ->searchable()
                            ->required(),
                        Forms\Components\TextInput::make('refund_account_name')
                            ->label('Nama Pemilik Rekening')
                            ->required()
                            ->maxLength(150),
                        Forms\Components\TextInput::make('refund_account_number')
                            ->label('Nomor Rekening')
                            ->required()
                            ->maxLength(50),
                        Forms\Components\TextInput::make('refund_amount')
                            ->label('Nominal Refund (Rp)')
                            ->numeric()
                            ->minValue(0)
                            ->default(fn ($record) => app(\App\Services\RefundService::class)->prorataSuggestion($record))
                            ->helperText('Default: nilai prorata sisa kelas.'),
                    ])
                    ->action(function ($record, array $data) {
                        try {
                            app(\App\Services\RefundService::class)->request(
                                $record,
                                $data,
                                \Filament\Facades\Filament::auth()->user()?->name ?? 'admin'
                            );
                            \Filament\Facades\Filament::notify('success', "Pengajuan refund untuk {$record->order_code} dibuat.");
                        } catch (\Illuminate\Validation\ValidationException $e) {
                            \Filament\Facades\Filament::notify('danger', collect($e->errors())->flatten()->first() ?: $e->getMessage());
                        } catch (\Throwable $e) {
                            \Filament\Facades\Filament::notify('danger', 'Gagal membuat refund: ' . $e->getMessage());
                        }
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Ajukan Refund')
                    ->modalSubheading('Pengajuan akan masuk ke daftar refund untuk direview. Uang belum ditransfer pada tahap ini.'),
                Tables\Actions\Action::make('refund_approve')
                    ->label('Setujui Refund')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record) => $record->refund_status === 'requested'
                        && \Filament\Facades\Filament::auth()->user()?->hasPermission(UserPermission::REFUNDS_EDIT))
                    ->form([
                        Forms\Components\TextInput::make('refund_amount')
                            ->label('Nominal Disetujui (Rp)')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->default(fn ($record) => (int) ($record->refund_amount ?? $record->refund_suggested_amount ?? 0)),
                        Forms\Components\Textarea::make('refund_notes')
                            ->label('Catatan Admin')
                            ->rows(3),
                    ])
                    ->action(function ($record, array $data) {
                        try {
                            app(\App\Services\RefundService::class)->approve(
                                $record,
                                (int) $data['refund_amount'],
                                $data['refund_notes'] ?? null,
                                \Filament\Facades\Filament::auth()->user()?->name ?? 'admin'
                            );
                            \Filament\Facades\Filament::notify('success', "Refund {$record->order_code} disetujui. Lanjutkan ke proses transfer.");
                        } catch (\Illuminate\Validation\ValidationException $e) {
                            \Filament\Facades\Filament::notify('danger', collect($e->errors())->flatten()->first() ?: $e->getMessage());
                        } catch (\Throwable $e) {
                            \Filament\Facades\Filament::notify('danger', 'Gagal menyetujui refund: ' . $e->getMessage());
                        }
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Setujui Refund')
                    ->modalSubheading('Nominal final akan dicatat. Transfer dana dilakukan manual pada langkah berikutnya.'),
                Tables\Actions\Action::make('refund_reject')
                    ->label('Tolak Refund')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn ($record) => in_array($record->refund_status, ['requested', 'approved'], true)
                        && \Filament\Facades\Filament::auth()->user()?->hasPermission(UserPermission::REFUNDS_EDIT))
                    ->form([
                        Forms\Components\Textarea::make('refund_notes')
                            ->label('Alasan Penolakan')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function ($record, array $data) {
                        try {
                            app(\App\Services\RefundService::class)->reject(
                                $record,
                                $data['refund_notes'],
                                \Filament\Facades\Filament::auth()->user()?->name ?? 'admin'
                            );
                            \Filament\Facades\Filament::notify('success', "Refund {$record->order_code} ditolak.");
                        } catch (\Illuminate\Validation\ValidationException $e) {
                            \Filament\Facades\Filament::notify('danger', collect($e->errors())->flatten()->first() ?: $e->getMessage());
                        } catch (\Throwable $e) {
                            \Filament\Facades\Filament::notify('danger', 'Gagal menolak refund: ' . $e->getMessage());
                        }
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Tolak Refund')
                    ->modalSubheading('Pengajuan refund akan ditolak dan tidak ada dana yang dikembalikan.'),
                Tables\Actions\Action::make('refund_process')
                    ->label('Proses Transfer')
                    ->icon('heroicon-o-credit-card')
                    ->color('primary')
                    ->visible(fn ($record) => $record->refund_status === 'approved'
                        && \Filament\Facades\Filament::auth()->user()?->hasPermission(UserPermission::REFUNDS_PROCESS))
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
                    ->action(function ($record, array $data) {
                        try {
                            app(\App\Services\RefundService::class)->process(
                                $record,
                                $data,
                                \Filament\Facades\Filament::auth()->user()?->name ?? 'admin'
                            );
                            \Filament\Facades\Filament::notify('success', "Refund {$record->order_code} selesai. Paket ditutup dan pengeluaran tercatat.");
                        } catch (\Illuminate\Validation\ValidationException $e) {
                            \Filament\Facades\Filament::notify('danger', collect($e->errors())->flatten()->first() ?: $e->getMessage());
                        } catch (\Throwable $e) {
                            \Filament\Facades\Filament::notify('danger', 'Gagal memproses refund: ' . $e->getMessage());
                        }
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Proses Transfer Refund')
                    ->modalSubheading('Pastikan dana sudah ditransfer. Tindakan ini menutup paket, membatalkan booking aktif, dan mencatat pengeluaran. Tidak dapat dibatalkan.'),
                Tables\Actions\EditAction::make()
                    ->visible(fn ($record) => static::canEdit($record)),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn () => \Filament\Facades\Filament::auth()->user()?->hasPermission(\App\Support\UserPermission::ORDERS_DELETE))
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Hapus Order')
                    ->modalSubheading('Anda yakin ingin menghapus data order ini? Tindakan ini tidak dapat dibatalkan.')
                    ->successNotificationTitle('Data berhasil dihapus.'),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()
                    ->visible(fn () => \Filament\Facades\Filament::auth()->user()?->hasPermission(\App\Support\UserPermission::ORDERS_DELETE))
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Hapus Order Terpilih')
                    ->modalSubheading('Semua data order yang dipilih akan dihapus permanen.')
                    ->successNotificationTitle('Data berhasil dihapus.'),
            ])
            ->defaultSort('created_at', 'desc');
    }
    
    public static function canCreate(): bool
    {
        return parent::canCreate()
            && (\Filament\Facades\Filament::auth()->user()?->hasPermission(UserPermission::ORDERS_CREATE) ?? false);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }    
}