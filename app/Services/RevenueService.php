<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Order;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class RevenueService
{
    /**
     * Status order yang dianggap sudah dibayar / aktif.
     */
    public const ORDER_STATUSES = ['paid', 'active', 'settlement', 'success', 'capture'];

    /**
     * Status transaksi yang dianggap pembayaran berhasil.
     */
    public const TRANSACTION_STATUSES = ['paid', 'success', 'settlement', 'capture'];

    public static function orderQuery(): Builder
    {
        return Order::query()->whereIn('status', self::ORDER_STATUSES);
    }

    public static function transactionQuery(): Builder
    {
        return Transaction::query()->whereIn('status', self::TRANSACTION_STATUSES);
    }

    public static function orderRevenue(?Carbon $start = null, ?Carbon $end = null): int
    {
        return (int) self::orderQuery()
            ->when($start && $end, fn (Builder $query) => $query->whereBetween('created_at', [$start, $end]))
            ->selectRaw('COALESCE(SUM(amount - COALESCE(discount, 0)), 0) as total')
            ->first()->total ?? 0;
    }

    public static function transactionRevenue(?Carbon $start = null, ?Carbon $end = null): int
    {
        return (int) self::transactionQuery()
            ->when($start && $end, fn (Builder $query) => $query->whereBetween('created_at', [$start, $end]))
            ->selectRaw('COALESCE(SUM(amount), 0) as total')
            ->first()->total ?? 0;
    }

    public static function refundExpense(?Carbon $start = null, ?Carbon $end = null): int
    {
        return (int) Expense::query()
            ->where('category', 'refund')
            ->when($start && $end, fn (Builder $query) => $query->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()]))
            ->selectRaw('COALESCE(SUM(amount), 0) as total')
            ->first()->total ?? 0;
    }

    public static function netRevenue(?Carbon $start = null, ?Carbon $end = null): int
    {
        return self::transactionRevenue($start, $end) - self::refundExpense($start, $end);
    }
}
