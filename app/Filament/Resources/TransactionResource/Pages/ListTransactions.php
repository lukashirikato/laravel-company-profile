<?php

namespace App\Filament\Resources\TransactionResource\Pages;

use App\Filament\Resources\TransactionResource;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Actions\Action;

class ListTransactions extends ListRecords
{
    protected static string $resource = TransactionResource::class;

    protected function getActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->visible(fn () => TransactionResource::canCreate()),
        ];
    }

    protected function getTableHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('Export Excel (CSV)')
                ->icon('heroicon-o-download')
                ->color('success')
                ->visible(fn () => TransactionResource::canExport())
                ->form($this->exportFilterForm())
                ->action(fn (array $data) => redirect()->route('admin.export.transactions.csv', array_filter($data))),

            Action::make('exportPdf')
                ->label('Export PDF')
                ->icon('heroicon-o-document-text')
                ->color('danger')
                ->visible(fn () => TransactionResource::canExport())
                ->form($this->exportFilterForm())
                ->action(fn (array $data) => redirect()->route('admin.export.transactions.pdf', array_filter($data))),
        ];
    }

    protected function exportFilterForm(): array
    {
        return [
            DatePicker::make('from')->label('Dari Tanggal'),
            DatePicker::make('to')->label('Sampai Tanggal'),
            Select::make('status')->label('Status')->placeholder('Semua Status')
                ->options([
                    'pending' => 'pending',
                    'paid' => 'paid',
                    'settlement' => 'settlement',
                    'success' => 'success',
                    'failed' => 'failed',
                    'expired' => 'expired',
                    'cancelled' => 'cancelled',
                ]),
        ];
    }
}
