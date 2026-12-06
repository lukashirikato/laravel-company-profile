<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TransactionResource\Pages;
use App\Models\Transaction;
use App\Models\Customer;
use App\Models\Package;
use App\Support\UserPermission;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Resources\Form;
use Filament\Resources\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;

class TransactionResource extends BaseResource
{
    protected static ?string $model = Transaction::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';
    protected static ?string $navigationGroup = 'Sales';
    protected static ?string $navigationLabel = 'Transactions';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Transaction Details')
                ->schema([
                    Forms\Components\Select::make('customer_id')
                        ->label('Customer')
                        ->options(fn () => \Illuminate\Support\Facades\Cache::remember('filament.select.customers', 3600, function () {
                            return Customer::query()->orderBy('name')->pluck('name', 'id')->toArray();
                        }))
                        ->searchable()
                        ->required(),

                    Forms\Components\Select::make('package_id')
                        ->label('Package')
                        ->options(fn () => \Illuminate\Support\Facades\Cache::remember('filament.select.packages', 3600, function () {
                            return Package::query()->orderBy('name')->pluck('name', 'id')->toArray();
                        }))
                        ->searchable()
                        ->nullable(),

                    Forms\Components\TextInput::make('customer_name')
                        ->label('Customer Name')
                        ->maxLength(255)
                        ->nullable(),

                    Forms\Components\TextInput::make('amount')
                        ->label('Amount')
                        ->numeric()
                        ->required(),

                    Forms\Components\Select::make('status')
                        ->label('Status')
                        ->options([
                            'pending' => 'pending',
                            'paid' => 'paid',
                            'settlement' => 'settlement',
                            'success' => 'success',
                            'failed' => 'failed',
                            'expired' => 'expired',
                            'cancelled' => 'cancelled',
                        ])
                        ->required(),

                    Forms\Components\TextInput::make('payment_type')
                        ->label('Payment Type')
                        ->maxLength(50)
                        ->nullable(),

                    Forms\Components\TextInput::make('transaction_id')
                        ->label('Transaction ID')
                        ->maxLength(255)
                        ->nullable(),

                    Forms\Components\TextInput::make('midtrans_transaction_id')
                        ->label('Midtrans Transaction ID')
                        ->maxLength(255)
                        ->nullable(),

                    Forms\Components\TextInput::make('fraud_status')
                        ->label('Fraud Status')
                        ->maxLength(255)
                        ->nullable(),

                    Forms\Components\Textarea::make('description')
                        ->label('Description')
                        ->rows(3)
                        ->nullable(),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order_id')
                    ->label('Order Code')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Customer')
                    ->getStateUsing(fn($record) => $record->customer_name ?? $record->customer?->name)
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('package.name')
                    ->label('Package')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('amount')
                    ->label('Amount')
                    ->formatStateUsing(fn($state) => 'Rp' . number_format((float) $state, 0, ',', '.'))
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'warning' => 'pending',
                        'success' => ['paid', 'settlement', 'success'],
                        'danger' => ['failed', 'expired', 'cancelled'],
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
                    ])
                    ->toggleable(),

                Tables\Columns\TextColumn::make('transaction_id')
                    ->label('Transaction ID')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('midtrans_transaction_id')
                    ->label('Midtrans ID')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('fraud_status')
                    ->label('Fraud')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'pending',
                        'paid' => 'paid',
                        'settlement' => 'settlement',
                        'success' => 'success',
                        'failed' => 'failed',
                        'expired' => 'expired',
                        'cancelled' => 'cancelled',
                    ]),

                    Tables\Filters\SelectFilter::make('payment_type')
                    ->label('Payment Method')
                    ->options(fn() => \Illuminate\Support\Facades\Cache::remember('filament.filters.transaction.payment_types', 600, function () {
                        return Transaction::query()->distinct()->pluck('payment_type', 'payment_type')->filter()->toArray();
                    })),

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
                            ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('transactions.created_at', '>=', $d))
                            ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate('transactions.created_at', '<=', $d));
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('View')
                    ->icon('heroicon-o-eye')
                    ->url(fn($record) => route('filament.resources.transactions.edit', [$record->id])),

                Tables\Actions\EditAction::make()
                    ->visible(fn ($record) => static::canEdit($record)),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn () => \Filament\Facades\Filament::auth()->user()?->hasPermission(\App\Support\UserPermission::TRANSACTIONS_DELETE))
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Hapus Transaction')
                    ->modalSubheading(fn($record) => "Anda yakin ingin menghapus transaction {$record->transaction_id}? Tindakan ini tidak dapat dibatalkan.")
                    ->successNotificationTitle('Data berhasil dihapus.'),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()
                    ->visible(fn () => \Filament\Facades\Filament::auth()->user()?->hasPermission(\App\Support\UserPermission::TRANSACTIONS_DELETE))
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Hapus Transaction Terpilih')
                    ->modalSubheading('Semua data transaction yang dipilih akan dihapus permanen.')
                    ->successNotificationTitle('Data berhasil dihapus.'),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function canCreate(): bool
    {
        return parent::canCreate()
            && (\Filament\Facades\Filament::auth()->user()?->hasPermission(UserPermission::TRANSACTIONS_CREATE) ?? false);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTransactions::route('/'),
            'create' => Pages\CreateTransaction::route('/create'),
            'edit' => Pages\EditTransaction::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['customer:id,name', 'package:id,name'])
            ->select('transactions.*')
            ->latest('created_at');
    }
}
