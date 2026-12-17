<?php

namespace App\Services;

use App\Models\CustomerSchedule;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderRefundEvent;
use App\Models\Transaction;
use App\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RefundService
{
    public const STATUS_REQUESTED = 'requested';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_PROCESSED = 'processed';

    public const PAID_STATUSES = ['paid', 'active', 'settlement', 'success'];

    public function slaDays(): int
    {
        return max(1, (int) config('refund.sla_days', 3));
    }

    public function agingDays(Order $order): ?int
    {
        if (! $order->refund_requested_at) {
            return null;
        }

        return max(0, (int) $order->refund_requested_at->diffInDays(now()));
    }

    public function isOverdue(Order $order): bool
    {
        if (! in_array($order->refund_status, [self::STATUS_REQUESTED, self::STATUS_APPROVED], true)) {
            return false;
        }

        $aging = $this->agingDays($order);

        return $aging !== null && $aging > $this->slaDays();
    }

    /**
     * Total uang yang benar-benar dibayar (setelah diskon).
     */
    public function paidAmount(Order $order): int
    {
        return max(0, (int) $order->amount - (int) ($order->discount ?? 0));
    }

    /**
     * Nominal refund usulan berdasarkan sisa kelas (prorata).
     */
    public function prorataSuggestion(Order $order): int
    {
        $paid = $this->paidAmount($order);

        if ($paid <= 0) {
            return 0;
        }

        $order->loadMissing('package');
        $quota = (int) ($order->package->quota ?? 0);

        if ($quota <= 0 || $order->remaining_classes === null) {
            return $paid;
        }

        $remaining = max(0, min((int) $order->remaining_classes, $quota));

        if ($remaining >= $quota) {
            return $paid;
        }

        return (int) round($paid * $remaining / $quota);
    }

    public function canRequest(Order $order): bool
    {
        return in_array($order->status, self::PAID_STATUSES, true)
            && empty($order->refund_status);
    }

    public function canRevert(Order $order): bool
    {
        return $order->refund_status === self::STATUS_PROCESSED
            && filled($order->refund_previous_status);
    }

    /**
     * Member / admin membuat pengajuan refund.
     */
    public function request(Order $order, array $data, ?string $requestedBy = null): Order
    {
        $order = DB::transaction(function () use ($order, $data, $requestedBy) {
            $order = Order::query()->with('package')->lockForUpdate()->whereKey($order->id)->firstOrFail();

            if (! $this->canRequest($order)) {
                throw ValidationException::withMessages([
                    'refund' => 'Order ini tidak memenuhi syarat untuk pengajuan refund.',
                ]);
            }

            $suggestion = $this->prorataSuggestion($order);

            $order->update([
                'refund_status' => self::STATUS_REQUESTED,
                'refund_amount' => (int) ($data['refund_amount'] ?? $suggestion),
                'refund_suggested_amount' => $suggestion,
                'refund_reason' => $data['refund_reason'] ?? null,
                'refund_method' => 'bank_transfer',
                'refund_bank' => $data['refund_bank'] ?? null,
                'refund_account_name' => $data['refund_account_name'] ?? null,
                'refund_account_number' => $data['refund_account_number'] ?? null,
                'refund_requested_by' => $requestedBy,
                'refund_requested_at' => now(),
            ]);

            $this->logEvent(
                $order,
                null,
                self::STATUS_REQUESTED,
                'requested',
                (int) $order->refund_amount,
                $order->refund_reason,
                $requestedBy,
                ['suggested_amount' => $suggestion]
            );

            return $order->refresh();
        });

        $this->notifyAdminNewRequest($order);

        MemberNotifier::refundRequested(
            $order->customer,
            $this->packageName($order),
            (string) $order->order_code
        );

        return $order;
    }

    /**
     * Admin menyetujui refund dan menetapkan nominal final.
     */
    public function approve(Order $order, int $amount, ?string $notes = null, ?string $admin = null): Order
    {
        $order = DB::transaction(function () use ($order, $amount, $notes, $admin) {
            $order = Order::query()->with('package', 'customer')->lockForUpdate()->whereKey($order->id)->firstOrFail();

            if ($order->refund_status !== self::STATUS_REQUESTED) {
                throw ValidationException::withMessages([
                    'refund' => 'Hanya refund berstatus diajukan yang dapat disetujui.',
                ]);
            }

            $max = $this->paidAmount($order);

            if ($amount < 0 || $amount > $max) {
                throw ValidationException::withMessages([
                    'refund' => 'Nominal refund harus antara 0 dan Rp ' . number_format($max, 0, ',', '.') . '.',
                ]);
            }

            $previousStatus = $order->refund_status;

            $order->update([
                'refund_status' => self::STATUS_APPROVED,
                'refund_amount' => $amount,
                'refund_notes' => $notes,
                'refund_approved_by' => $admin,
                'refund_approved_at' => now(),
            ]);

            $this->logEvent(
                $order,
                $previousStatus,
                self::STATUS_APPROVED,
                'approved',
                $amount,
                $notes,
                $admin
            );

            return $order->refresh();
        });

        $this->notifyMember(
            $order,
            'Halo ' . $this->memberName($order) . "!\n\n"
            . 'Pengajuan refund paket ' . $this->packageName($order) . ' (order #' . $order->order_code . ') telah DISETUJUI.' . "\n"
            . 'Nominal: Rp ' . number_format((int) $order->refund_amount, 0, ',', '.') . "\n\n"
            . 'Dana akan ditransfer ke rekening yang kamu isi. Kami kabari lagi setelah transfer selesai.' . "\n\n"
            . '*FTM Society*'
        );

        MemberNotifier::refundApproved(
            $order->customer,
            $this->packageName($order),
            (string) $order->order_code,
            (int) ($order->refund_amount ?? 0)
        );

        return $order;
    }

    /**
     * Admin menolak pengajuan refund.
     */
    public function reject(Order $order, string $notes, ?string $admin = null): Order
    {
        $order = DB::transaction(function () use ($order, $notes, $admin) {
            $order = Order::query()->with('package', 'customer')->lockForUpdate()->whereKey($order->id)->firstOrFail();

            if (! in_array($order->refund_status, [self::STATUS_REQUESTED, self::STATUS_APPROVED], true)) {
                throw ValidationException::withMessages([
                    'refund' => 'Refund ini tidak dapat ditolak pada status saat ini.',
                ]);
            }

            $previousStatus = $order->refund_status;

            $order->update([
                'refund_status' => self::STATUS_REJECTED,
                'refund_notes' => $notes,
                'refund_approved_by' => $admin,
                'refund_approved_at' => now(),
            ]);

            $this->logEvent(
                $order,
                $previousStatus,
                self::STATUS_REJECTED,
                'rejected',
                (int) ($order->refund_amount ?? 0),
                $notes,
                $admin
            );

            return $order->refresh();
        });

        $this->notifyMember(
            $order,
            'Halo ' . $this->memberName($order) . "!\n\n"
            . 'Pengajuan refund paket ' . $this->packageName($order) . ' (order #' . $order->order_code . ') belum dapat kami setujui.' . "\n"
            . 'Alasan: ' . $notes . "\n\n"
            . 'Jika ada pertanyaan, silakan hubungi admin FTM Society.' . "\n\n"
            . '*FTM Society*'
        );

        MemberNotifier::refundRejected(
            $order->customer,
            $this->packageName($order),
            (string) $order->order_code
        );

        return $order;
    }

    /**
     * Finalisasi: uang sudah ditransfer, tutup paket & catat pengeluaran.
     */
    public function process(Order $order, array $data, ?string $admin = null): Order
    {
        $order = DB::transaction(function () use ($order, $data, $admin) {
            $order = Order::query()->with('package', 'customer')->lockForUpdate()->whereKey($order->id)->firstOrFail();

            if ($order->refund_status !== self::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'refund' => 'Hanya refund yang sudah disetujui yang dapat diproses.',
                ]);
            }

            $amount = (int) ($order->refund_amount ?? 0);
            $previousStatus = $order->refund_status;
            $previousOrderStatus = $order->status;
            $previousClasses = $order->remaining_classes;
            $previousQuota = $order->remaining_quota;

            // Lock row customer: serialisasi agar penyesuaian quota tidak saling timpa
            // antar refund yang berjalan bersamaan.
            $customer = $order->customer;
            if ($customer) {
                $customer = \App\Models\Customer::query()
                    ->whereKey($customer->id)
                    ->lockForUpdate()
                    ->first();
            }

            $cancelledIds = CustomerSchedule::query()
                ->where('order_id', $order->id)
                ->where('status', 'confirmed')
                ->pluck('id')
                ->all();

            CustomerSchedule::query()
                ->whereIn('id', $cancelledIds)
                ->update([
                    'status' => 'cancelled',
                    'cancelled_at' => now(),
                    'cancelled_by' => 'refund',
                    'cancellation_reason' => 'Refund paket',
                ]);

            $expense = null;

            if ($amount > 0) {
                $expense = Expense::create([
                    'title' => 'Refund ' . $order->order_code,
                    'category' => 'refund',
                    'amount' => $amount,
                    'expense_date' => now()->toDateString(),
                    'note' => 'Refund paket ' . ($order->package->name ?? '-')
                        . ' untuk ' . ($order->customer_name ?? $order->customer?->name ?? '-'),
                ]);
            }

            $order->update([
                'refund_status' => self::STATUS_PROCESSED,
                'refund_method' => $data['refund_method'] ?? $order->refund_method ?? 'bank_transfer',
                'refund_reference' => $data['refund_reference'] ?? $order->refund_reference,
                'refund_proof' => $data['refund_proof'] ?? $order->refund_proof,
                'refund_notes' => $this->mergeNote($order->refund_notes, $data['refund_notes'] ?? null),
                'refund_processed_by' => $admin,
                'refund_processed_at' => now(),
                'refund_previous_status' => $previousOrderStatus,
                'refund_previous_remaining_classes' => $previousClasses,
                'refund_previous_remaining_quota' => $previousQuota,
                'refund_cancelled_schedule_ids' => $cancelledIds,
                'refund_expense_id' => $expense?->id,
                'refund_reverted_at' => null,
                'status' => 'refunded',
                'remaining_classes' => 0,
                'remaining_quota' => 0,
            ]);

            $this->logEvent(
                $order,
                $previousStatus,
                self::STATUS_PROCESSED,
                'processed',
                $amount,
                $data['refund_notes'] ?? null,
                $admin,
                [
                    'refund_method' => $order->refund_method,
                    'refund_reference' => $order->refund_reference,
                    'refund_proof' => $order->refund_proof,
                    'cancelled_schedule_ids' => $cancelledIds,
                    'expense_id' => $expense?->id,
                ]
            );

            // Reversal kuota member: sisa session yang masih dipegang tidak boleh
            // tetap bisa dipakai setelah uang dikembalikan (mencegah akses gratis).
            if ($order->quota_applied && $customer && (int) $previousQuota > 0) {
                $newQuota = max(0, (int) $customer->quota - (int) $previousQuota);
                $customer->update(['quota' => $newQuota]);

                $this->logEvent(
                    $order,
                    $previousStatus,
                    self::STATUS_PROCESSED,
                    'quota_reversed',
                    $amount,
                    'Kuota customer dikurangi ' . (int) $previousQuota . ' session (sisa refund)',
                    $admin,
                    ['quota_before' => (int) $customer->quota + (int) $previousQuota, 'quota_after' => $newQuota]
                );
            }

            // Sinkronkan status transaksi pembayaran agar konsisten dengan refund
            // (mencegah transaksi tetap tampil "Berhasil" di riwayat member).
            $transaction = Transaction::where('transaction_id', $order->order_code)->first();
            if ($transaction) {
                $transaction->update(['status' => 'refunded']);
            }

            return $order->refresh();
        });

        $this->notifyMember(
            $order,
            'Halo ' . $this->memberName($order) . "!\n\n"
            . 'Refund paket ' . $this->packageName($order) . ' (order #' . $order->order_code . ') sudah DIPROSES.' . "\n"
            . 'Nominal: Rp ' . number_format((int) $order->refund_amount, 0, ',', '.') . "\n"
            . 'Tujuan: ' . ($order->refund_bank ?: '-') . ' a/n ' . ($order->refund_account_name ?: '-') . "\n\n"
            . 'Silakan cek mutasi rekening kamu. Terima kasih sudah menjadi bagian dari FTM Society.' . "\n\n"
            . '*FTM Society*'
        );

        MemberNotifier::refundProcessed(
            $order->customer,
            $this->packageName($order),
            (string) $order->order_code,
            (int) ($order->refund_amount ?? 0)
        );

        return $order;
    }

    /**
     * Koreksi refund yang sudah diproses: kembalikan order, booking, dan expense.
     */
    public function revertProcessed(Order $order, string $reason, ?string $admin = null): Order
    {
        $order = DB::transaction(function () use ($order, $reason, $admin) {
            $order = Order::query()->with('package', 'customer')->lockForUpdate()->whereKey($order->id)->firstOrFail();

            if (! $this->canRevert($order)) {
                throw ValidationException::withMessages([
                    'refund' => 'Refund ini tidak dapat dikoreksi karena snapshot data tidak tersedia.',
                ]);
            }

            $previousOrderStatus = $order->refund_previous_status;
            $previousClasses = $order->refund_previous_remaining_classes;
            $previousQuota = $order->refund_previous_remaining_quota;
            $cancelledIds = $order->refund_cancelled_schedule_ids ?: [];
            $expenseId = $order->refund_expense_id;

            // Lock row customer agar penyesuaian quota revert konsisten.
            $customer = $order->customer;
            if ($customer) {
                $customer = \App\Models\Customer::query()
                    ->whereKey($customer->id)
                    ->lockForUpdate()
                    ->first();
            }

            if (! empty($cancelledIds)) {
                CustomerSchedule::query()
                    ->whereIn('id', $cancelledIds)
                    ->where('status', 'cancelled')
                    ->where('cancelled_by', 'refund')
                    ->update([
                        'status' => 'confirmed',
                        'cancelled_at' => null,
                        'cancelled_by' => null,
                        'cancellation_reason' => null,
                    ]);
            }

            if ($expenseId) {
                Expense::query()->whereKey($expenseId)->delete();
            }

            $order->update([
                'refund_status' => self::STATUS_APPROVED,
                'refund_notes' => $this->mergeNote($order->refund_notes, 'Koreksi proses refund: ' . $reason),
                'refund_processed_by' => null,
                'refund_processed_at' => null,
                'refund_previous_status' => null,
                'refund_previous_remaining_classes' => null,
                'refund_previous_remaining_quota' => null,
                'refund_cancelled_schedule_ids' => null,
                'refund_expense_id' => null,
                'refund_reverted_at' => now(),
                'status' => $previousOrderStatus,
                'remaining_classes' => $previousClasses,
                'remaining_quota' => $previousQuota,
            ]);

            // Kembalikan kuota member yang tadi direversal saat refund diproses.
            if ($customer && (int) $previousQuota > 0) {
                $newQuota = (int) $customer->quota + (int) $previousQuota;
                $customer->update(['quota' => $newQuota]);

                $this->logEvent(
                    $order,
                    self::STATUS_PROCESSED,
                    self::STATUS_APPROVED,
                    'quota_restored',
                    (int) ($order->refund_amount ?? 0),
                    'Kuota customer dikembalikan ' . (int) $previousQuota . ' session (revert refund)',
                    $admin,
                    ['quota_before' => (int) $customer->quota - (int) $previousQuota, 'quota_after' => $newQuota]
                );
            }

            $this->logEvent(
                $order,
                self::STATUS_PROCESSED,
                self::STATUS_APPROVED,
                'reverted',
                (int) ($order->refund_amount ?? 0),
                $reason,
                $admin,
                [
                    'restored_order_status' => $previousOrderStatus,
                    'restored_schedule_ids' => $cancelledIds,
                    'deleted_expense_id' => $expenseId,
                ]
            );

            return $order->refresh();
        });

        $this->notifyAdminNewRequest($order);

        return $order;
    }

    private function logEvent(
        Order $order,
        ?string $fromStatus,
        string $toStatus,
        string $action,
        ?int $amount,
        ?string $notes,
        ?string $actor,
        array $metadata = []
    ): void {
        OrderRefundEvent::create([
            'order_id' => $order->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'action' => $action,
            'amount' => $amount,
            'notes' => $notes,
            'actor' => $actor ?: 'system',
            'metadata' => $metadata ?: null,
        ]);

        AuditLogger::record(
            'refund.' . $action,
            $order,
            ['refund_status' => $fromStatus],
            [
                'refund_status' => $toStatus,
                'refund_amount' => $amount,
                'notes' => $notes,
            ],
            array_merge($metadata, ['actor' => $actor ?: 'system'])
        );
    }

    private function memberName(Order $order): string
    {
        return $order->customer?->name ?? $order->customer_name ?? 'Member';
    }

    private function packageName(Order $order): string
    {
        return $order->package?->name ?? 'paket';
    }

    private function notifyMember(Order $order, string $message): void
    {
        try {
            $phone = $order->customer?->phone_number;

            if (! $phone) {
                return;
            }

            app(WhatsAppService::class)->send($phone, $message);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Refund WhatsApp notification failed', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function notifyAdminNewRequest(Order $order): void
    {
        try {
            AdminNotificationService::notify(
                'refund_requested',
                'Pengajuan refund baru',
                $this->memberName($order) . ' mengajukan refund paket ' . $this->packageName($order) . ' (order #' . $order->order_code . ')',
                [
                    'related_id' => $order->id,
                    'related_type' => Order::class,
                    'data' => [
                        'url' => '/admin/refunds',
                        'amount' => $order->refund_amount,
                    ],
                ]
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Admin refund notification failed', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function mergeNote(?string $existing, ?string $incoming): ?string
    {
        $incoming = trim((string) $incoming);

        if ($incoming === '') {
            return $existing;
        }

        return trim(($existing ? $existing . "\n" : '') . $incoming);
    }
}
