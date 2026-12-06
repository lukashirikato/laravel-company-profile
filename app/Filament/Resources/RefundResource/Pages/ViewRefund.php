<?php

namespace App\Filament\Resources\RefundResource\Pages;

use App\Filament\Resources\RefundResource;
use App\Models\Order;
use Filament\Resources\Pages\Page;

class ViewRefund extends Page
{
    protected static string $resource = RefundResource::class;

    protected static string $view = 'filament.resources.refund-resource.pages.view-refund';

    public Order $record;

    public function mount($record): void
    {
        $this->record = RefundResource::getEloquentQuery()->whereKey($record)->firstOrFail();

        abort_unless(RefundResource::canView($this->record), 403);
    }

    public function getTitle(): string
    {
        return 'Refund ' . $this->record->order_code;
    }
}
