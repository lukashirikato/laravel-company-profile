<?php

namespace App\Services;

use App\Models\CustomerSchedule;
use App\Models\Expense;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RefundService
{
    public const STATUS_REQUESTED = 'requested';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_PROCESSED = 'processed';

    public const PAID_STATUSES = ['paid', 'active', 'settlement', 'success'];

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

    /**
     * Member / admin membuat pengajuan refund.
     */
    public function request(Order $order, array $data, ?string $requestedBy = null): Order
    {
        $order = DB::transaction(function () use ($order, $data, $requestedBy) {
            $order = Order::query()->with('package')->lockForUpdate()->whereKey($order->id)->firstOrFail();

            if (!$this->canRequest($order)) {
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

            return $order->refresh();
        });

        $this->notifyAdminNewRequest($order);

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

            $order->update([
                'refund_status' => self::STATUS_APPROVED,
                'refund_amount' => $amount,
                'refund_notes' => $notes,
                'refund_approved_by' => $admin,
                'refund_approved_at' => now(),
            ]);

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

        return $order;
    }

    /**
     * Admin menolak pengajuan refund.
     */
    public function reject(Order $order, string $notes, ?string $admin = null): Order
    {
        $order = DB::transaction(function () use ($order, $notes, $admin) {
            $order = Order::query()->with('package', 'customer')->lockForUpdate()->whereKey($order->id)->firstOrFail();

            if (!in_array($order->refund_status, [self::STATUS_REQUESTED, self::STATUS_APPROVED], true)) {
                throw ValidationException::withMessages([
                    'refund' => 'Refund ini tidak dapat ditolak pada status saat ini.',
                ]);
            }

            $order->update([
                'refund_status' => self::STATUS_REJECTED,
                'refund_notes' => $notes,
                'refund_approved_by' => $admin,
                'refund_approved_at' => now(),
            ]);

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

            CustomerSchedule::query()
                ->where('order_id', $order->id)
                ->where('status', 'confirmed')
                ->update([
                    'status' => 'cancelled',
                    'cancelled_at' => now(),
                    'cancelled_by' => 'refund',
                    'cancellation_reason' => 'Refund paket',
                ]);

            $order->update([
                'refund_status' => self::STATUS_PROCESSED,
                'refund_method' => $data['refund_method'] ?? $order->refund_method ?? 'bank_transfer',
                'refund_reference' => $data['refund_reference'] ?? $order->refund_reference,
                'refund_proof' => $data['refund_proof'] ?? $order->refund_proof,
                'refund_notes' => $this->mergeNote($order->refund_notes, $data['refund_notes'] ?? null),
                'refund_processed_by' => $admin,
                'refund_processed_at' => now(),
                'status' => 'refunded',
                'remaining_classes' => 0,
                'remaining_quota' => 0,
            ]);

            if ($amount > 0) {
                Expense::create([
                    'title' => 'Refund ' . $order->order_code,
                    'category' => 'refund',
                    'amount' => $amount,
                    'expense_date' => now()->toDateString(),
                    'note' => 'Refund paket ' . ($order->package->name ?? '-')
                        . ' untuk ' . ($order->customer_name ?? $order->customer?->name ?? '-'),
                ]);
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

        return $order;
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

            if (!$phone) {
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
                        'url' => '/admin/orders?tableFilters[refund_status][value]=requested',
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
