<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Filament\Facades\Filament;
use Midtrans\Config;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\CustomerSchedule;
use App\Models\Booking;
use App\Models\Attendance;
use App\Models\Package;
use App\Models\Expense;
use App\Models\Schedule;
use App\Models\ClassModel;
use App\Models\ClassGroup;
use App\Models\Voucher;
use App\Models\User;
use App\Models\Instructor;
use App\Models\WhatsAppTemplate;
use App\Observers\CustomerObserver;
use App\Observers\OrderObserver;
use App\Observers\TransactionObserver;
use App\Observers\CustomerScheduleObserver;
use App\Observers\BookingObserver;
use App\Observers\AttendanceObserver;
use App\Observers\AuditObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot()
    {

         if (env('APP_ENV') === 'production') {
        URL::forceScheme('https');
    }
    
        // Midtrans Configuration
        Config::$serverKey     = config('midtrans.server_key');
        Config::$clientKey     = config('midtrans.client_key');

        // Pastikan boolean, bukan string
        Config::$isProduction  = filter_var(config('midtrans.is_production'), FILTER_VALIDATE_BOOLEAN);

        // Keamanan & 3DS wajib true
        Config::$isSanitized   = true;
        Config::$is3ds         = true;

        

        // ─────────────────────────────────────────────
        // Admin Notification Observers
        // ─────────────────────────────────────────────
        Customer::observe(CustomerObserver::class);
        Order::observe(OrderObserver::class);
        Transaction::observe(TransactionObserver::class);
        CustomerSchedule::observe(CustomerScheduleObserver::class);
        Booking::observe(BookingObserver::class);
        Attendance::observe(AttendanceObserver::class);

        // Audit trail untuk mutasi admin pada data berisiko tinggi.
        $auditedModels = [
            Order::class,
            Transaction::class,
            Expense::class,
            Package::class,
            Customer::class,
            Schedule::class,
            ClassModel::class,
            ClassGroup::class,
            Voucher::class,
            User::class,
            CustomerSchedule::class,
            Attendance::class,
            Instructor::class,
            WhatsAppTemplate::class,
        ];

        foreach ($auditedModels as $auditedModel) {
            $auditedModel::observe(AuditObserver::class);
        }
    }
}