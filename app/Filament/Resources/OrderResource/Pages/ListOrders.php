<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Actions\Action;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->visible(fn () => OrderResource::canCreate()),
        ];
    }

    protected function getTableHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('Export Excel (CSV)')
                ->icon('heroicon-o-download')
                ->color('success')
                ->visible(fn () => OrderResource::canExport())
                ->form($this->exportFilterForm())
                ->action(fn (array $data) => redirect()->route('admin.export.orders.csv', array_filter($data))),

            Action::make('exportPdf')
                ->label('Export PDF')
                ->icon('heroicon-o-document-text')
                ->color('danger')
                ->visible(fn () => OrderResource::canExport())
                ->form($this->exportFilterForm())
                ->action(fn (array $data) => redirect()->route('admin.export.orders.pdf', array_filter($data))),
        ];
    }

    protected function exportFilterForm(): array
    {
        return [
            DatePicker::make('from')->label('Dari Tanggal'),
            DatePicker::make('to')->label('Sampai Tanggal'),
            Select::make('status')->label('Status')->placeholder('Semua Status')
                ->options([
                    'pending' => 'Pending',
                    'processing' => 'Processing',
                    'completed' => 'Completed',
                    'cancelled' => 'Cancelled',
                    'paid' => 'Paid',
                    'refunded' => 'Refunded',
                ]),
        ];
    }
}
