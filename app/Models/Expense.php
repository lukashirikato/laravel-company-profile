<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * App\Models\Expense
 *
 * Catatan pengeluaran operasional (finance).
 *
 * @property int $id
 * @property string $title
 * @property string|null $category
 * @property float $amount
 * @property \Carbon\Carbon $expense_date
 * @property string|null $note
 */
class Expense extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'category',
        'amount',
        'expense_date',
        'note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date',
    ];

    public const CATEGORIES = [
        'operasional' => 'Operasional',
        'gaji' => 'Gaji & Honor',
        'sewa' => 'Sewa Tempat',
        'utilitas' => 'Listrik, Air & Internet',
        'peralatan' => 'Peralatan & Maintenance',
        'marketing' => 'Marketing & Promosi',
        'refund' => 'Refund Member',
        'lainnya' => 'Lainnya',
    ];

    public function scopeBetweenDates(Builder $query, $from, $to): Builder
    {
        return $query
            ->when($from, fn (Builder $q) => $q->whereDate('expense_date', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('expense_date', '<=', $to));
    }
}
