<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuditLogResource\Pages;
use App\Models\AuditLog;
use App\Models\User;
use Filament\Forms;
use Filament\Resources\Table;
use Filament\Tables;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

class AuditLogResource extends BaseResource
{
    protected static ?string $model = AuditLog::class;

    protected static ?string $permissionModule = 'audit';

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationLabel = 'Audit Log';

    protected static ?string $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 90;

    protected static ?string $slug = 'audit-logs';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i:s')
                    ->sortable(),

                Tables\Columns\TextColumn::make('actor_name')
                    ->label('Admin')
                    ->searchable()
                    ->default('-'),

                Tables\Columns\BadgeColumn::make('event')
                    ->label('Aksi')
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'created' => 'Dibuat',
                        'updated' => 'Diubah',
                        'deleted' => 'Dihapus',
                        default => ucfirst($state),
                    })
                    ->colors([
                        'success' => 'created',
                        'warning' => 'updated',
                        'danger' => 'deleted',
                    ]),

                Tables\Columns\TextColumn::make('auditable_type')
                    ->label('Model')
                    ->formatStateUsing(fn ($state) => class_basename((string) $state))
                    ->searchable(),

                Tables\Columns\TextColumn::make('model_label')
                    ->label('Data')
                    ->searchable()
                    ->limit(36),

                Tables\Columns\TextColumn::make('auditable_id')
                    ->label('ID')
                    ->sortable(),

                Tables\Columns\TextColumn::make('old_values')
                    ->label('Sebelum')
                    ->formatStateUsing(fn ($state) => static::jsonPreview($state))
                    ->wrap()
                    ->limit(80)
                    ->toggleable(),

                Tables\Columns\TextColumn::make('new_values')
                    ->label('Sesudah')
                    ->formatStateUsing(fn ($state) => static::jsonPreview($state))
                    ->wrap()
                    ->limit(80)
                    ->toggleable(),

                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('event')
                    ->label('Aksi')
                    ->options([
                        'created' => 'Dibuat',
                        'updated' => 'Diubah',
                        'deleted' => 'Dihapus',
                    ]),

                SelectFilter::make('user_id')
                    ->label('Admin')
                    ->options(fn () => User::query()->whereIn('role', ['owner', 'admin'])->orderBy('name')->pluck('name', 'id')->all()),

                Filter::make('created_at')
                    ->label('Rentang Waktu')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Dari'),
                        Forms\Components\DatePicker::make('to')->label('Sampai'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['to'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAuditLogs::route('/'),
        ];
    }

    private static function jsonPreview($value): string
    {
        if (! is_array($value) || $value === []) {
            return '-';
        }

        $parts = [];

        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $item = json_encode($item, JSON_UNESCAPED_UNICODE);
            }

            $parts[] = $key . ': ' . mb_strimwidth((string) $item, 0, 60, '...');
        }

        return implode(' | ', $parts);
    }
}
