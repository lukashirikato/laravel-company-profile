<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Transaction;
use App\Services\RefundService;
use App\Services\RevenueService;
use App\Support\UserPermission;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    private function orderQuery(Request $request)
    {
        return Order::query()
            ->with(['customer:id,name', 'package:id,name'])
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->query('to')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('payment_type'), fn ($q) => $q->where('payment_type', $request->query('payment_type')))
            ->orderByDesc('created_at');
    }

    private function transactionQuery(Request $request)
    {
        return Transaction::query()
            ->with(['customer:id,name', 'package:id,name'])
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->query('to')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('payment_type'), fn ($q) => $q->where('payment_type', $request->query('payment_type')))
            ->orderByDesc('created_at');
    }

    private function customerQuery(Request $request)
    {
        return Customer::query()
            ->with('package:id,name')
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->query('to')))
            ->orderByDesc('created_at');
    }

    private function refundQuery(Request $request)
    {
        return Order::query()
            ->with(['customer:id,name', 'package:id,name'])
            ->whereNotNull('refund_status')
            ->when($request->filled('from'), fn ($q) => $q->whereDate('refund_requested_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('refund_requested_at', '<=', $request->query('to')))
            ->when($request->filled('status'), fn ($q) => $q->where('refund_status', $request->query('status')))
            ->orderByDesc('refund_requested_at');
    }

    private function expenseQuery(Request $request)
    {
        return Expense::query()
            ->when($request->filled('from'), fn ($q) => $q->whereDate('expense_date', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('expense_date', '<=', $request->query('to')))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->query('category')))
            ->orderByDesc('expense_date');
    }

    private function authorizeExport(Request $request, string $permission): void
    {
        abort_unless($request->user() && $request->user()->hasPermission($permission), 403);
    }

    private function filename(string $base, string $ext): string
    {
        return $base . '_' . now()->format('Ymd_His') . '.' . $ext;
    }

    private function streamCsv(array $headers, iterable $rows, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function ordersCsv(Request $request): StreamedResponse
    {
        $this->authorizeExport($request, UserPermission::ORDERS_EXPORT);

        $rows = (function () use ($request) {
            foreach ($this->orderQuery($request)->cursor() as $o) {
                yield [
                    $o->order_code,
                    optional($o->created_at)->format('Y-m-d H:i'),
                    $o->customer->name ?? $o->customer_name,
                    $o->package->name ?? '-',
                    (float) $o->amount,
                    (float) ($o->discount ?? 0),
                    (float) $o->amount - (float) ($o->discount ?? 0),
                    $o->payment_type,
                    $o->status,
                ];
            }
        })();

        return $this->streamCsv(
            ['Order Code', 'Tanggal', 'Customer', 'Paket', 'Amount', 'Discount', 'Net', 'Metode', 'Status'],
            $rows,
            $this->filename('orders', 'csv')
        );
    }

    public function ordersPdf(Request $request)
    {
        $this->authorizeExport($request, UserPermission::ORDERS_EXPORT);

        $orders = $this->orderQuery($request)->limit(5000)->get();

        return Pdf::loadView('exports.orders', [
            'orders' => $orders,
            'from' => $request->query('from'),
            'to' => $request->query('to'),
            'status' => $request->query('status'),
        ])->setPaper('a4', 'landscape')->download($this->filename('orders', 'pdf'));
    }

    public function transactionsCsv(Request $request): StreamedResponse
    {
        $this->authorizeExport($request, UserPermission::TRANSACTIONS_EXPORT);

        $rows = (function () use ($request) {
            foreach ($this->transactionQuery($request)->cursor() as $t) {
                yield [
                    optional($t->created_at)->format('Y-m-d H:i'),
                    $t->order_id,
                    $t->customer_name ?? ($t->customer->name ?? '-'),
                    $t->package->name ?? '-',
                    (float) $t->amount,
                    $t->payment_type,
                    $t->status,
                    $t->transaction_id,
                ];
            }
        })();

        return $this->streamCsv(
            ['Tanggal', 'Order Code', 'Customer', 'Paket', 'Amount', 'Metode', 'Status', 'Transaction ID'],
            $rows,
            $this->filename('transactions', 'csv')
        );
    }

    public function transactionsPdf(Request $request)
    {
        $this->authorizeExport($request, UserPermission::TRANSACTIONS_EXPORT);

        $transactions = $this->transactionQuery($request)->limit(5000)->get();

        return Pdf::loadView('exports.transactions', [
            'transactions' => $transactions,
            'from' => $request->query('from'),
            'to' => $request->query('to'),
            'status' => $request->query('status'),
        ])->setPaper('a4', 'landscape')->download($this->filename('transactions', 'pdf'));
    }

    public function customersCsv(Request $request): StreamedResponse
    {
        $this->authorizeExport($request, UserPermission::CUSTOMERS_EXPORT);

        $rows = (function () use ($request) {
            foreach ($this->customerQuery($request)->cursor() as $c) {
                yield [
                    $c->id,
                    $c->name,
                    $c->phone_number,
                    $c->email,
                    $c->package->name ?? '-',
                    (int) ($c->quota ?? 0),
                    optional($c->created_at)->format('Y-m-d H:i'),
                ];
            }
        })();

        return $this->streamCsv(
            ['ID', 'Nama', 'Telepon', 'Email', 'Paket', 'Quota', 'Terdaftar'],
            $rows,
            $this->filename('customers', 'csv')
        );
    }

    public function refundsCsv(Request $request): StreamedResponse
    {
        $this->authorizeExport($request, UserPermission::REFUNDS_EXPORT);

        $rows = (function () use ($request) {
            foreach ($this->refundQuery($request)->cursor() as $o) {
                yield [
                    $o->order_code,
                    optional($o->refund_requested_at)->format('Y-m-d H:i'),
                    $o->customer->name ?? $o->customer_name,
                    $o->package->name ?? '-',
                    (float) ($o->refund_amount ?? 0),
                    $o->refund_status,
                    $o->refund_method,
                    $o->refund_bank,
                    $o->refund_account_name,
                    $o->refund_account_number,
                    $o->refund_requested_by,
                    optional($o->refund_approved_at)->format('Y-m-d H:i'),
                    optional($o->refund_processed_at)->format('Y-m-d H:i'),
                    $o->refund_reference,
                ];
            }
        })();

        return $this->streamCsv(
            [
                'Order Code', 'Diajukan', 'Customer', 'Paket', 'Nominal Refund', 'Status',
                'Metode', 'Bank', 'Nama Rekening', 'No Rekening', 'Diajukan Oleh',
                'Disetujui', 'Diproses', 'Referensi',
            ],
            $rows,
            $this->filename('refunds', 'csv')
        );
    }

    public function refundsPdf(Request $request)
    {
        $this->authorizeExport($request, UserPermission::REFUNDS_EXPORT);

        $refunds = $this->refundQuery($request)->limit(5000)->get();

        return Pdf::loadView('exports.refunds', [
            'refunds' => $refunds,
            'from' => $request->query('from'),
            'to' => $request->query('to'),
            'status' => $request->query('status'),
        ])->setPaper('a4', 'landscape')->download($this->filename('refunds', 'pdf'));
    }

    public function expensesCsv(Request $request): StreamedResponse
    {
        $this->authorizeExport($request, UserPermission::EXPENSES_EXPORT);

        $rows = (function () use ($request) {
            foreach ($this->expenseQuery($request)->cursor() as $e) {
                yield [
                    optional($e->expense_date)->format('Y-m-d'),
                    $e->title,
                    $e->category,
                    (float) $e->amount,
                    $e->note,
                ];
            }
        })();

        return $this->streamCsv(
            ['Tanggal', 'Judul', 'Kategori', 'Nominal', 'Catatan'],
            $rows,
            $this->filename('expenses', 'csv')
        );
    }

    public function expensesPdf(Request $request)
    {
        $this->authorizeExport($request, UserPermission::EXPENSES_EXPORT);

        $expenses = $this->expenseQuery($request)->limit(5000)->get();

        return Pdf::loadView('exports.expenses', [
            'expenses' => $expenses,
            'from' => $request->query('from'),
            'to' => $request->query('to'),
            'category' => $request->query('category'),
        ])->setPaper('a4', 'landscape')->download($this->filename('expenses', 'pdf'));
    }

    public function financeCsv(Request $request): StreamedResponse
    {
        $this->authorizeExport($request, UserPermission::FINANCE_EXPORT);

        $rows = $this->financeRows($request);

        return $this->streamCsv(
            ['Bulan', 'Pemasukan', 'Refund', 'Pengeluaran Lain', 'Total Pengeluaran', 'Laba Bersih'],
            $rows,
            $this->filename('finance', 'csv')
        );
    }

    public function financePdf(Request $request)
    {
        $this->authorizeExport($request, UserPermission::FINANCE_EXPORT);

        $rows = $this->financeRows($request);

        return Pdf::loadView('exports.finance', [
            'rows' => $rows,
            'from' => $request->query('from'),
            'to' => $request->query('to'),
        ])->setPaper('a4', 'landscape')->download($this->filename('finance', 'pdf'));
    }

    private function financeRows(Request $request): iterable
    {
        $from = $request->filled('from')
            ? Carbon::parse($request->query('from'))->startOfDay()
            : now()->subMonths(11)->startOfMonth();

        $to = $request->filled('to')
            ? Carbon::parse($request->query('to'))->endOfDay()
            : now()->endOfMonth();

        // Konsisten dengan dashboard & RevenueService: revenue dihitung dari transaksi berhasil.
        $income = Transaction::query()
            ->whereIn('status', RevenueService::TRANSACTION_STATUSES)
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as m, SUM(amount) as total")
            ->groupBy('m')
            ->pluck('total', 'm');

        $refunds = Expense::query()
            ->where('category', 'refund')
            ->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw("DATE_FORMAT(expense_date, '%Y-%m') as m, SUM(amount) as total")
            ->groupBy('m')
            ->pluck('total', 'm');

        $otherExpenses = Expense::query()
            ->where(function ($query) {
                $query->where('category', '!=', 'refund')->orWhereNull('category');
            })
            ->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw("DATE_FORMAT(expense_date, '%Y-%m') as m, SUM(amount) as total")
            ->groupBy('m')
            ->pluck('total', 'm');

        $months = collect($income->keys())
            ->merge($refunds->keys())
            ->merge($otherExpenses->keys())
            ->unique()
            ->sort()
            ->values();

        return $months->map(function (string $month) use ($income, $refunds, $otherExpenses) {
            $in = (float) ($income[$month] ?? 0);
            $refund = (float) ($refunds[$month] ?? 0);
            $other = (float) ($otherExpenses[$month] ?? 0);

            return [
                $month,
                $in,
                $refund,
                $other,
                $refund + $other,
                $in - $refund - $other,
            ];
        });
    }
}
