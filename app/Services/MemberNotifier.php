<?php

namespace App\Services;

use App\Models\Customer;
use App\Notifications\MemberInboxNotification;
use Illuminate\Support\Facades\Log;

class MemberNotifier
{
    /**
     * Simpan notifikasi in-app untuk member. Tidak pernah melempar exception
     * agar alur utama (booking/pembayaran) tidak ikut gagal.
     */
    public static function push(
        ?Customer $customer,
        string $title,
        string $body,
        ?string $url = null,
        string $type = 'info',
        array $meta = []
    ): void {
        if (! $customer) {
            return;
        }

        try {
            $customer->notify(new MemberInboxNotification($title, $body, $url, $type, $meta));
        } catch (\Throwable $e) {
            Log::warning('Failed to store member in-app notification', [
                'customer_id' => $customer->id,
                'title' => $title,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public static function bookingConfirmed(?Customer $customer, string $className, string $date, string $time): void
    {
        self::push(
            $customer,
            'Booking kelas dikonfirmasi',
            sprintf('%s pada %s pukul %s sudah masuk jadwal Anda.', $className, $date, $time),
            route('member.my-classes'),
            'booking'
        );
    }

    public static function paymentReceived(?Customer $customer, string $packageName, string $orderCode): void
    {
        self::push(
            $customer,
            'Pembayaran berhasil',
            sprintf('Pembayaran paket %s (%s) sudah kami terima.', $packageName, $orderCode),
            route('member.packages.index'),
            'payment'
        );
    }

    public static function bookingCancelled(?Customer $customer, string $className, bool $creditReturned): void
    {
        self::push(
            $customer,
            'Booking dibatalkan',
            sprintf(
                '%s telah dibatalkan.%s',
                $className,
                $creditReturned ? ' 1 kredit kelas dikembalikan ke paket Anda.' : ''
            ),
            route('member.my-classes'),
            'booking'
        );
    }
}
