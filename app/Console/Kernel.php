<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // ========================================
        // AUTO-EXPIRE PACKAGES
        // ========================================
        // Jalankan setiap hari jam 00:00 untuk mengupdate status paket yang sudah expired
        $schedule->command('packages:auto-expire')
            ->daily()
            ->at('00:00')
            ->timezone('Asia/Jakarta')
            ->withoutOverlapping()
            ->runInBackground()
            ->onSuccess(function () {
                \Log::info('✅ Auto-expire packages berhasil dijalankan');
            })
            ->onFailure(function () {
                \Log::error('❌ Auto-expire packages gagal dijalankan');
            });

        // ========================================
        // AUTO-CHECKOUT ATTENDANCE (QR SYSTEM)
        // ========================================
        // Jalankan setiap 30 menit untuk auto-checkout member yang sudah melewati 60 menit
        // Waktu operasional: 06:00 - 22:00 (jam operasional gym)
        $schedule->command('attendance:process-auto-checkout')
            ->everyThirtyMinutes()
            ->between('06:00', '22:00')
            ->timezone('Asia/Jakarta')
            ->withoutOverlapping()
            ->onSuccess(function () {
                \Log::info('✅ Auto-checkout scheduler berhasil dijalankan');
            })
            ->onFailure(function () {
                \Log::error('❌ Auto-checkout scheduler gagal dijalankan');
            });

        // ========================================
        // REMINDER JADWAL PELATIH (HARIAN, 06:00)
        // ========================================
        // Satu pesan WhatsApp per pelatih berisi seluruh sesi mengajar hari itu.
        $schedule->command('trainers:send-schedule-reminder')
            ->daily()
            ->at('06:00')
            ->timezone('Asia/Jakarta')
            ->withoutOverlapping()
            ->runInBackground()
            ->onSuccess(function () {
                \Log::info('✅ Reminder jadwal pelatih berhasil dijalankan');
            })
            ->onFailure(function () {
                \Log::error('❌ Reminder jadwal pelatih gagal dijalankan');
            });

        // ========================================
        // AUTO-CLEANUP ADMIN NOTIFICATIONS
        // ========================================
        // Hapus notif admin yang lebih dari 30 hari, jam 03:00 daily
        $schedule->command('admin-notifications:cleanup --days=30')
            ->daily()
            ->at('03:00')
            ->timezone('Asia/Jakarta')
            ->withoutOverlapping()
            ->runInBackground();

        // ========================================
        // REMINDER PAKET AKAN EXPIRED
        // ========================================
        // Kirim notifikasi untuk paket yang akan expired dalam 3 hari.
        $schedule->command('packages:send-expiring-reminder --days=3')
            ->daily()
            ->at('09:00')
            ->timezone('Asia/Jakarta')
            ->withoutOverlapping()
            ->runInBackground()
            ->onSuccess(function () {
                \Log::info('✅ Reminder paket akan expired berhasil dijalankan');
            })
            ->onFailure(function () {
                \Log::error('❌ Reminder paket akan expired gagal dijalankan');
            });

        // ========================================
        // REMINDER KELAS MEMBER (H-1 & 2 JAM)
        // ========================================
        // Kirim WhatsApp + notifikasi in-app sebelum kelas dimulai.
        $schedule->command('bookings:send-class-reminders')
            ->everyFifteenMinutes()
            ->timezone('Asia/Jakarta')
            ->withoutOverlapping()
            ->runInBackground()
            ->onSuccess(function () {
                \Log::info('✅ Reminder kelas member berhasil dijalankan');
            })
            ->onFailure(function () {
                \Log::error('❌ Reminder kelas member gagal dijalankan');
            });

        // ========================================
        // BACKUP DATABASE
        // ========================================
        // Backup database setiap hari jam 02:00, simpan 14 hari terakhir.
        $schedule->command('db:backup --keep-days=14')
            ->daily()
            ->at('02:00')
            ->timezone('Asia/Jakarta')
            ->withoutOverlapping()
            ->runInBackground()
            ->onSuccess(function () {
                \Log::info('✅ Database backup berhasil');
            })
            ->onFailure(function () {
                \Log::error('❌ Database backup gagal');
            });

        // ========================================
        // QUEUE WORKER (FALLBACK TANPA SUPERVISOR)
        // ========================================
        // Memproses job antrean (notifikasi WhatsApp / reminder) lewat cron scheduler.
        // Di production dengan supervisor, worker ini boleh dimatikan.
        $schedule->command('queue:work --stop-when-empty --tries=3 --sleep=1')
            ->everyMinute()
            ->withoutOverlapping(10)
            ->runInBackground();

        // ========================================
        // CLEANUP DATA LAMA (OPTIONAL)
        // ========================================
        // Hapus log atau temporary data setiap minggu
        /*
        $schedule->command('logs:clean')
            ->weekly()
            ->sundays()
            ->at('01:00')
            ->timezone('Asia/Jakarta');
        */

        // ========================================
        // AUTO-FOLLOWUP CHECK — CUSTOMER YANG PERLU DIFOLLOW
        // ========================================
        // Scan setiap hari jam 08:00 untuk customer yang paketnya expired/belum beli
        $schedule->command('customer:check-followup')
            ->daily()
            ->at('08:00')
            ->timezone('Asia/Jakarta')
            ->withoutOverlapping()
            ->runInBackground()
            ->onSuccess(function () {
                \Log::info('✅ Follow-up check berhasil dijalankan');
            })
            ->onFailure(function () {
                \Log::error('❌ Follow-up check gagal dijalankan');
            });

        // ========================================
        // BACKUP DATABASE (OPTIONAL)
        // ========================================
        // Backup database setiap hari jam 02:00
        /*
        $schedule->command('backup:run')
            ->daily()
            ->at('02:00')
            ->timezone('Asia/Jakarta')
            ->onSuccess(function () {
                \Log::info('✅ Database backup berhasil');
            })
            ->onFailure(function () {
                \Log::error('❌ Database backup gagal');
            });
        */
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}