<?php

namespace App\Filament\Resources\RefundResource\Pages;

use App\Filament\Resources\RefundResource;
use App\Services\RefundService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Actions\Action;

class ListRefunds extends ListRecords
{
    protected static string $resource = RefundResource::class;

    protected static ?string $title = 'Refund';

    protected function getActions(): array
    {
        return [];
    }

    protected function getTableHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('Export CSV')
                ->icon('heroicon-o-download')
                ->color('success')
                ->visible(fn () => RefundResource::canExport())
                ->form($this->exportFilterForm())
                ->action(fn (array $data) => redirect()->route('admin.export.refunds.csv', array_filter($data))),

            Action::make('exportPdf')
                ->label('Export PDF')
                ->icon('heroicon-o-document-text')
                ->color('danger')
                ->visible(fn () => RefundResource::canExport())
                ->form($this->exportFilterForm())
                ->action(fn (array $data) => redirect()->route('admin.export.refunds.pdf', array_filter($data))),
        ];
    }

    protected function exportFilterForm(): array
    {
        return [
            DatePicker::make('from')->label('Diajukan dari'),
            DatePicker::make('to')->label('Diajukan sampai'),
            Select::make('status')
                ->label('Status')
                ->placeholder('Semua Status')
                ->options([
                    RefundService::STATUS_REQUESTED => 'Diajukan',
                    RefundService::STATUS_APPROVED => 'Disetujui',
                    RefundService::STATUS_REJECTED => 'Ditolak',
                    RefundService::STATUS_PROCESSED => 'Selesai',
                ]),
        ];
    }
}
