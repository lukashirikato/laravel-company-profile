<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Transaction;
use Barryvdh\DomPDF\Facade\Pdf;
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
}
