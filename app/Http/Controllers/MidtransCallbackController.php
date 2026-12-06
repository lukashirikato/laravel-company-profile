<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\Customer;
use App\Models\Package;

class MidtransCallbackController extends Controller
{
    public function handle(Request $request)
    {
        Log::info('Midtrans Callback Received', [
            'order_id' => $request->order_id,
            'transaction_status' => $request->transaction_status,
            'payment_type' => $request->payment_type,
        ]);

        // Validasi signature key
        $serverKey = config('midtrans.server_key');
        $hash = hash('sha512',
            $request->order_id .
            $request->status_code .
            $request->gross_amount .
            $serverKey
        );

        $givenSignature = (string) $request->signature_key;

        if ($givenSignature === '' || !hash_equals($hash, $givenSignature)) {
            Log::error('Invalid Signature Key');
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        // Ambil order berdasarkan order_code (Midtrans mengirim order_id = order_code, bukan PK id)
        $order = Order::where('order_code', $request->order_id)->first();
        if (!$order) {
            Log::error('Order tidak ditemukan', [
                'midtrans_order_id' => $request->order_id,
            ]);
            return response()->json(['message' => 'Order not found'], 404);
        }

        // Jangan timpa order yang sudah direfund oleh notifikasi telat/berulang.
        if ($order->status === 'refunded' || $order->refund_status === 'processed') {
            Log::info('Order sudah direfund - callback legacy diabaikan', [
                'order_code' => $order->order_code,
            ]);
            return response()->json(['message' => 'OK']);
        }

        // Verifikasi nominal hanya untuk status pembayaran sukses (cegah salah nominal / manipulasi)
        $isPaidStatus = in_array($request->transaction_status, ['capture', 'settlement']);
        if ($isPaidStatus && (int) $request->gross_amount !== (int) $order->amount) {
            Log::error('Nominal pembayaran tidak cocok dengan order', [
                'order_code'    => $order->order_code,
                'order_amount'  => $order->amount,
                'gross_amount'  => $request->gross_amount,
            ]);
            return response()->json(['message' => 'Amount mismatch'], 400);
        }

        // Ambil customer
        $customer = Customer::find($order->customer_id);

        // Ambil package
        $package = Package::find($order->package_id);

        // Update order (normalisasi status ke internal status agar konsisten dengan flow checkout)
        $statusMap = [
            'capture'    => 'paid',
            'settlement' => 'paid',
            'pending'    => 'pending',
            'deny'       => 'failed',
            'cancel'     => 'cancelled',
            'expire'     => 'expired',
            'failure'    => 'failed',
        ];

        $mappedStatus = $statusMap[$request->transaction_status] ?? 'failed';

        // Jangan turunkan order yang sudah lunas ke status non-lunas oleh notifikasi telat.
        $paidStatuses = ['paid', 'active', 'settlement', 'success'];
        if (in_array($order->status, $paidStatuses, true) && !in_array($mappedStatus, $paidStatuses, true)) {
            Log::info('Order sudah lunas - callback status non-lunas diabaikan', [
                'order_code' => $order->order_code,
                'current_status' => $order->status,
                'incoming_status' => $mappedStatus,
            ]);
            return response()->json(['message' => 'OK']);
        }

        $order->update([
            'status'         => $mappedStatus,
            'payment_type'   => $request->payment_type,
            'transaction_id' => $request->transaction_id,
        ]);

        // ================================
        // 🔥 ANTI DUPLIKAT TRANSAKSI
        // ================================
        // Satu transaksi = satu midtrans_transaction_id
        $transaction = Transaction::where('transaction_id', $request->transaction_id)->first();

        if (!$transaction) {
            // Buat transaksi baru jika belum ada
            $transaction = Transaction::create([
                'order_id'                 => $order->id,
                'customer_id'              => $order->customer_id,
                'customer_name'            => $customer->name ?? 'Unknown Customer',
                'package_id'               => $order->package_id,
                'description'              => $package->description ?? '-',
                'amount'                   => $order->amount,
                'status'                   => $mappedStatus,
                'payment_type'             => $request->payment_type,
                'transaction_id'           => $request->transaction_id,
                'midtrans_transaction_id'  => $request->transaction_id,
                'fraud_status'             => $request->fraud_status ?? null,
                'signature_key'            => $request->signature_key,
            ]);

        } else {
            // Kalau callback datang lagi → update saja
            $transaction->update([
                'status'                   => $mappedStatus,
                'payment_type'             => $request->payment_type,
                'fraud_status'             => $request->fraud_status ?? null,
                'signature_key'            => $request->signature_key,
            ]);
        }

        Log::info('Callback Berhasil Diproses', ['transaction_id' => $transaction->id]);

        return response()->json(['message' => 'OK']);
    }
}
