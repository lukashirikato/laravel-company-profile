<?php

namespace App\Filament\Resources\ExpenseResource\Pages;

use App\Filament\Resources\ExpenseResource;
use App\Models\Expense;
use Filament\Pages\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Actions\Action;

class ListExpenses extends ListRecords
{
    protected static string $resource = ExpenseResource::class;

    protected function getActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->visible(fn () => ExpenseResource::canCreate()),
        ];
    }

    protected function getTableHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('Export CSV')
                ->icon('heroicon-o-download')
                ->color('success')
                ->visible(fn () => ExpenseResource::canExport())
                ->form($this->exportFilterForm())
                ->action(fn (array $data) => redirect()->route('admin.export.expenses.csv', array_filter($data))),

            Action::make('exportPdf')
                ->label('Export PDF')
                ->icon('heroicon-o-document-text')
                ->color('danger')
                ->visible(fn () => ExpenseResource::canExport())
                ->form($this->exportFilterForm())
                ->action(fn (array $data) => redirect()->route('admin.export.expenses.pdf', array_filter($data))),
        ];
    }

    protected function exportFilterForm(): array
    {
        return [
            \Filament\Forms\Components\DatePicker::make('from')->label('Dari Tanggal'),
            \Filament\Forms\Components\DatePicker::make('to')->label('Sampai Tanggal'),
            \Filament\Forms\Components\Select::make('category')
                ->label('Kategori')
                ->placeholder('Semua Kategori')
                ->options(Expense::CATEGORIES),
        ];
    }
}
