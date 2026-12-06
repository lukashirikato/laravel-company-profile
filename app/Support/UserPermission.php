<?php

namespace App\Support;

final class UserPermission
{
    // Customers
    public const CUSTOMERS_VIEW = 'customers.view';
    public const CUSTOMERS_CREATE = 'customers.create';
    public const CUSTOMERS_EDIT = 'customers.edit';
    public const CUSTOMERS_DELETE = 'customers.delete';
    public const CUSTOMERS_EXPORT = 'customers.export';

    // Orders & Transactions
    public const ORDERS_VIEW = 'orders.view';
    public const ORDERS_CREATE = 'orders.create';
    public const ORDERS_EDIT = 'orders.edit';
    public const ORDERS_DELETE = 'orders.delete';
    public const ORDERS_EXPORT = 'orders.export';
    public const TRANSACTIONS_VIEW = 'transactions.view';
    public const TRANSACTIONS_CREATE = 'transactions.create';
    public const TRANSACTIONS_EDIT = 'transactions.edit';
    public const TRANSACTIONS_DELETE = 'transactions.delete';
    public const TRANSACTIONS_EXPORT = 'transactions.export';

    // Packages & Vouchers
    public const PACKAGES_VIEW = 'packages.view';
    public const PACKAGES_CREATE = 'packages.create';
    public const PACKAGES_EDIT = 'packages.edit';
    public const PACKAGES_DELETE = 'packages.delete';
    public const VOUCHERS_VIEW = 'vouchers.view';
    public const VOUCHERS_CREATE = 'vouchers.create';
    public const VOUCHERS_EDIT = 'vouchers.edit';
    public const VOUCHERS_DELETE = 'vouchers.delete';
    public const VOUCHERS_EXPORT = 'vouchers.export';

    // Schedules & Attendance
    public const SCHEDULES_VIEW = 'schedules.view';
    public const SCHEDULES_CREATE = 'schedules.create';
    public const SCHEDULES_EDIT = 'schedules.edit';
    public const SCHEDULES_DELETE = 'schedules.delete';
    public const SCHEDULES_EXPORT = 'schedules.export';
    public const ATTENDANCE_VIEW = 'attendance.view';
    public const ATTENDANCE_CREATE = 'attendance.create';
    public const ATTENDANCE_EDIT = 'attendance.edit';
    public const ATTENDANCE_DELETE = 'attendance.delete';
    public const ATTENDANCE_EXPORT = 'attendance.export';
    public const CUSTOMER_SCHEDULES_VIEW = 'customer_schedules.view';
    public const CUSTOMER_SCHEDULES_EDIT = 'customer_schedules.edit';
    public const CUSTOMER_SCHEDULES_DELETE = 'customer_schedules.delete';

    // Finance
    public const FINANCE_VIEW = 'finance.view';
    public const FINANCE_EXPORT = 'finance.export';
    public const EXPENSES_VIEW = 'expenses.view';
    public const EXPENSES_CREATE = 'expenses.create';
    public const EXPENSES_EDIT = 'expenses.edit';
    public const EXPENSES_DELETE = 'expenses.delete';
    public const EXPENSES_EXPORT = 'expenses.export';

    // Refunds
    public const REFUNDS_VIEW = 'refunds.view';
    public const REFUNDS_EDIT = 'refunds.edit';
    public const REFUNDS_PROCESS = 'refunds.process';
    public const REFUNDS_REVERT = 'refunds.revert';
    public const REFUNDS_EXPORT = 'refunds.export';

    // Audit
    public const AUDIT_VIEW = 'audit.view';

    // Settings
    public const WA_TEMPLATES_MANAGE = 'wa_templates.manage';

    public static function all(): array
    {
        return array_keys(self::options());
    }

    /**
     * Izin baru untuk admin lama agar tidak kehilangan akses setelah
     * pembatasan view/edit/export diberlakukan. Tidak menambah create/delete.
     */
    public static function backfillForExistingAdmins(): array
    {
        return [
            self::CUSTOMERS_VIEW,
            self::CUSTOMERS_EDIT,
            self::CUSTOMERS_EXPORT,
            self::ORDERS_VIEW,
            self::ORDERS_EDIT,
            self::ORDERS_EXPORT,
            self::TRANSACTIONS_VIEW,
            self::TRANSACTIONS_EDIT,
            self::TRANSACTIONS_EXPORT,
            self::PACKAGES_VIEW,
            self::PACKAGES_EDIT,
            self::VOUCHERS_VIEW,
            self::VOUCHERS_EDIT,
            self::VOUCHERS_EXPORT,
            self::SCHEDULES_VIEW,
            self::SCHEDULES_EDIT,
            self::SCHEDULES_EXPORT,
            self::ATTENDANCE_VIEW,
            self::ATTENDANCE_EDIT,
            self::ATTENDANCE_EXPORT,
            self::CUSTOMER_SCHEDULES_VIEW,
            self::CUSTOMER_SCHEDULES_EDIT,
            self::CUSTOMER_SCHEDULES_DELETE,
            self::FINANCE_VIEW,
            self::FINANCE_EXPORT,
            self::EXPENSES_VIEW,
            self::EXPENSES_CREATE,
            self::EXPENSES_EDIT,
            self::EXPENSES_DELETE,
            self::EXPENSES_EXPORT,
            self::REFUNDS_VIEW,
            self::REFUNDS_EDIT,
            self::REFUNDS_PROCESS,
            self::REFUNDS_REVERT,
            self::REFUNDS_EXPORT,
            self::AUDIT_VIEW,
        ];
    }

    public static function options(): array
    {
        return [
            // Member
            self::CUSTOMERS_VIEW => '[LIHAT] Data Member & Follow Up',
            self::CUSTOMERS_CREATE => '[TAMBAH] Data Member & Follow Up',
            self::CUSTOMERS_EDIT => '[UBAH] Data Member & Follow Up',
            self::CUSTOMERS_DELETE => '[HAPUS] Data Member (Customer)',
            self::CUSTOMERS_EXPORT => '[EXPORT] Data Member',

            // Order
            self::ORDERS_VIEW => '[LIHAT] Pesanan / Invoice',
            self::ORDERS_CREATE => '[TAMBAH] Pesanan / Invoice',
            self::ORDERS_EDIT => '[UBAH] Pesanan / Invoice',
            self::ORDERS_DELETE => '[HAPUS] Pesanan / Invoice',
            self::ORDERS_EXPORT => '[EXPORT] Pesanan / Invoice',

            // Transaksi
            self::TRANSACTIONS_VIEW => '[LIHAT] Riwayat Transaksi',
            self::TRANSACTIONS_CREATE => '[TAMBAH] Riwayat Transaksi',
            self::TRANSACTIONS_EDIT => '[UBAH] Riwayat Transaksi',
            self::TRANSACTIONS_DELETE => '[HAPUS] Riwayat Transaksi',
            self::TRANSACTIONS_EXPORT => '[EXPORT] Riwayat Transaksi',

            // Paket
            self::PACKAGES_VIEW => '[LIHAT] Paket & Membership Program',
            self::PACKAGES_CREATE => '[TAMBAH] Paket & Membership Program',
            self::PACKAGES_EDIT => '[UBAH] Paket & Membership Program',
            self::PACKAGES_DELETE => '[HAPUS] Paket Program Membership',

            // Voucher
            self::VOUCHERS_VIEW => '[LIHAT] Voucher Promo & Diskon',
            self::VOUCHERS_CREATE => '[TAMBAH] Voucher Promo & Diskon',
            self::VOUCHERS_EDIT => '[UBAH] Voucher Promo & Diskon',
            self::VOUCHERS_DELETE => '[HAPUS] Voucher Promo & Diskon',
            self::VOUCHERS_EXPORT => '[EXPORT] Voucher Promo & Diskon',

            // Jadwal
            self::SCHEDULES_VIEW => '[LIHAT] Jadwal Kelas',
            self::SCHEDULES_CREATE => '[TAMBAH] Jadwal Kelas, Group & Label',
            self::SCHEDULES_EDIT => '[UBAH] Jadwal Kelas',
            self::SCHEDULES_DELETE => '[HAPUS] Jadwal Kelas',
            self::SCHEDULES_EXPORT => '[EXPORT] Jadwal Kelas',

            // Presensi
            self::ATTENDANCE_VIEW => '[LIHAT] Catatan Presensi / Check-in',
            self::ATTENDANCE_CREATE => '[TAMBAH] Catatan Presensi / Check-in',
            self::ATTENDANCE_EDIT => '[UBAH] Catatan Presensi / Check-in',
            self::ATTENDANCE_DELETE => '[HAPUS] Catatan Presensi / Check-in',
            self::ATTENDANCE_EXPORT => '[EXPORT] Catatan Presensi / Check-in',

            // Booking member
            self::CUSTOMER_SCHEDULES_VIEW => '[LIHAT] Booking Kelas Member',
            self::CUSTOMER_SCHEDULES_EDIT => '[UBAH] Booking Kelas Member',
            self::CUSTOMER_SCHEDULES_DELETE => '[HAPUS] Booking Kelas Member',

            // Keuangan
            self::FINANCE_VIEW => '[LIHAT] Laporan Keuangan',
            self::FINANCE_EXPORT => '[EXPORT] Laporan Keuangan',
            self::EXPENSES_VIEW => '[LIHAT] Pengeluaran',
            self::EXPENSES_CREATE => '[TAMBAH] Pengeluaran',
            self::EXPENSES_EDIT => '[UBAH] Pengeluaran',
            self::EXPENSES_DELETE => '[HAPUS] Pengeluaran',
            self::EXPENSES_EXPORT => '[EXPORT] Pengeluaran',

            // Refund
            self::REFUNDS_VIEW => '[LIHAT] Refund',
            self::REFUNDS_EDIT => '[SETUJUI/TOLAK] Refund',
            self::REFUNDS_PROCESS => '[PROSES] Transfer Refund',
            self::REFUNDS_REVERT => '[KOREKSI] Batalkan Proses Refund',
            self::REFUNDS_EXPORT => '[EXPORT] Refund',

            // Audit
            self::AUDIT_VIEW => '[LIHAT] Audit Log Admin',

            // Settings & Tools
            self::WA_TEMPLATES_MANAGE => '[KELOLA] Template Pesan WhatsApp',
        ];
    }
}
