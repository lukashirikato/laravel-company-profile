<?php

namespace App\Filament\Pages;

use App\Models\Expense;
use App\Services\DashboardAnalyticsService;
use App\Support\UserPermission;
use Carbon\Carbon;
use Filament\Pages\Page;

class FinancialReport extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationLabel = 'Laporan Keuangan';

    protected static ?string $title = 'Laporan Keuangan';

    protected static ?string $slug = 'laporan-keuangan';

    protected static ?string $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.financial-report';

    /** Filter periode aktif. */
    public string $range = '30d';

    public ?string $from = null;

    public ?string $to = null;

    public function mount(): void
    {
        abort_unless(auth('web')->user()?->hasPermission(UserPermission::FINANCE_VIEW), 403);

        $this->from = now()->subDays(29)->toDateString();
        $this->to = now()->toDateString();
    }

    protected static function shouldRegisterNavigation(): bool
    {
        return auth('web')->user()?->hasPermission(UserPermission::FINANCE_VIEW) ?? false;
    }

    public static function rangeOptions(): array
    {
        return [
            'today' => 'Hari Ini',
            '7d' => '7 Hari Terakhir',
            '30d' => '30 Hari Terakhir',
            '3m' => '3 Bulan Terakhir',
            '6m' => '6 Bulan Terakhir',
            '1y' => '1 Tahun Terakhir',
            'custom' => 'Rentang Kustom',
        ];
    }

    /**
     * Data laporan keuangan (pemasukan, pengeluaran, laba, grafik).
     */
    public function getReportProperty(): array
    {
        $range = $this->range ?: '30d';
        $from = $range === 'custom' ? $this->from : null;
        $to = $range === 'custom' ? $this->to : null;

        $overview = DashboardAnalyticsService::overview($range, $from, $to);
        $charts = DashboardAnalyticsService::charts($range, $from, $to);

        [$start, $end] = DashboardAnalyticsService::resolveRange($range, $from, $to);

        $expenseSeries = $this->expenseSeries($start, $end, (bool) ($charts['monthly'] ?? false));
        $expenseTotal = array_sum($expenseSeries);

        $income = (float) ($overview['revenue'] ?? 0);

        $expenseByCategory = Expense::query()
            ->betweenDates($start->toDateString(), $end->toDateString())
            ->selectRaw('COALESCE(category, "lainnya") as cat, SUM(amount) as total')
            ->groupBy('cat')
            ->pluck('total', 'cat')
            ->toArray();

        $categoryLabels = [];
        $categoryValues = [];
        foreach ($expenseByCategory as $cat => $total) {
            $categoryLabels[] = Expense::CATEGORIES[$cat] ?? ucfirst((string) $cat);
            $categoryValues[] = (float) $total;
        }

        return [
            'rangeLabel' => $overview['rangeLabel'] ?? '',
            'exportFrom' => $start->toDateString(),
            'exportTo' => $end->toDateString(),
            'income' => $income,
            'incomeDelta' => (float) ($overview['revenueDelta'] ?? 0),
            'incomeCount' => (int) ($overview['revenueCount'] ?? 0),
            'expenseTotal' => $expenseTotal,
            'net' => $income - $expenseTotal,
            'labels' => $charts['labels'] ?? [],
            'incomeSeries' => $charts['revenue'] ?? [],
            'expenseSeries' => $expenseSeries,
            'categoryLabels' => $categoryLabels,
            'categoryValues' => $categoryValues,
            'recentExpenses' => Expense::query()
                ->orderByDesc('expense_date')
                ->orderByDesc('id')
                ->limit(8)
                ->get(),
            'totalMembers' => (int) ($overview['totalMembers'] ?? 0),
            'bookings' => (int) ($overview['bookings'] ?? 0),
            'checkins' => (int) ($overview['checkins'] ?? 0),
        ];
    }

    /**
     * Seri pengeluaran diselaraskan dengan label grafik pemasukan.
     */
    private function expenseSeries(Carbon $start, Carbon $end, bool $monthly): array
    {
        $buckets = [];

        if ($monthly) {
            $cur = $start->copy()->startOfMonth();
            while ($cur->lte($end)) {
                $buckets[$cur->format('Y-m')] = 0.0;
                $cur->addMonth();
            }
        } else {
            $cur = $start->copy()->startOfDay();
            while ($cur->lte($end)) {
                $buckets[$cur->format('Y-m-d')] = 0.0;
                $cur->addDay();
            }
        }

        $format = $monthly ? '%Y-%m' : '%Y-%m-%d';

        Expense::query()
            ->betweenDates($start->toDateString(), $end->toDateString())
            ->selectRaw("DATE_FORMAT(expense_date, '$format') as d, SUM(amount) as c")
            ->groupBy('d')
            ->get()
            ->each(function ($row) use (&$buckets) {
                if (array_key_exists($row->d, $buckets)) {
                    $buckets[$row->d] = (float) $row->c;
                }
            });

        return array_values($buckets);
    }
}
