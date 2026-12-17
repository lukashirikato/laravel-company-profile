<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Package;
use App\Models\Attendance;
use App\Models\CustomerSchedule;
use App\Services\RefundService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class CustomerPackageController extends Controller
{
    /**
     * Display customer's packages dashboard
     */
    public function index()
    {
        $customerId = Auth::guard('customer')->id();

        Log::info('🔍 Customer Packages Index', [
            'customer_id' => $customerId,
        ]);

        // ✅ ACTIVE PACKAGES - Ambil dari tabel orders dengan status paid/active
        $activePackages = Order::with(['package', 'transaction'])
            ->where('customer_id', $customerId)
            ->whereIn('status', ['paid', 'active', 'settlement', 'success']) // ✅ Multiple status
            ->where(function($query) {
                // Paket masih aktif jika:
                // 1. expired_at NULL (belum diaktivasi atau unlimited), ATAU
                // 2. expired_at masih di masa depan, ATAU
                // 3. Baru dibeli dalam 7 hari terakhir (grace period untuk paket baru)
                $query->whereNull('expired_at')
                      ->orWhere('expired_at', '>', Carbon::now())
                      ->orWhere(function($q) {
                          $q->where('created_at', '>=', Carbon::now()->subDays(7))
                            ->whereNotIn('status', ['expired', 'cancelled', 'failed']);
                      });
            })
            ->orderByDesc('created_at')
            ->get();

        // ✅ PAST/EXPIRED PACKAGES
        $pastPackages = Order::with(['package', 'transaction'])
            ->where('customer_id', $customerId)
            ->whereIn('status', ['paid', 'active', 'settlement', 'success', 'expired', 'refunded'])
            ->where(function($query) {
                // Paket expired karena tanggal lewat, ATAU sudah direfund.
                $query->where(function ($q) {
                    $q->whereNotNull('expired_at')
                      ->where('expired_at', '<=', Carbon::now());
                })->orWhere('status', 'refunded');
            })
            ->orderByDesc('expired_at')
            ->limit(10)
            ->get();

        // ✅ AVAILABLE PACKAGES - Untuk section pembelian paket baru
        $availablePackages = Package::active()->latest()->get();

        Log::info('📦 Packages Found', [
            'active_count' => $activePackages->count(),
            'past_count' => $pastPackages->count(),
            'available_count' => $availablePackages->count(),
            'active_packages' => $activePackages->pluck('id')->toArray(),
            'past_packages' => $pastPackages->pluck('id')->toArray(),
        ]);

        return view('member.packages.index', [
            'activePackages' => $activePackages,
            'pastPackages' => $pastPackages,
            'availablePackages' => $availablePackages,
        ]);
    }

    /**
     * Show package detail (supports AJAX for modal)
     * 
     * @param int $id Order ID
     */
    public function show(Request $request, $id)
    {
        try {
            $customerId = Auth::guard('customer')->id();
            
            // Load order dengan authorization check
            $order = Order::with(['package', 'transaction', 'customer'])
                ->where('id', $id)
                ->where('customer_id', $customerId)
                ->firstOrFail();
            
            $pkg = $order->package;
            
            // ✅ GUNAKAN METHOD DARI MODEL
            $isExpired = $order->isExpired();
            $remainingDays = $order->getRemainingDays();
            $remainingTime = $order->getRemainingTime();
            
            // Get session history (attendance + booked schedules)
            $attendanceHistory = $this->getAttendanceHistory($order->id);
            $bookedSchedules = $this->getBookedSchedules($order->id);
            
            // Calculate progress
            $totalQuota = $pkg->quota ?? 0;
            $classesLeft = $order->remaining_classes ?? $totalQuota;
            $usedClasses = max(0, $totalQuota - $classesLeft);
            $usagePercent = $totalQuota > 0 ? round(($usedClasses / $totalQuota) * 100) : 0;
            
            // ✅ AJAX request → return JSON for modal
            if ($request->ajax() || $request->wantsJson()) {
                // Get payment type from order or transaction
                $paymentType = $order->payment_type;
                if (!$paymentType && $order->transaction) {
                    $paymentType = $order->transaction->payment_type;
                }
                
                return response()->json([
                    'success' => true,
                    'order' => [
                        'id' => $order->id,
                        'order_code' => $order->order_code,
                        'status' => $order->status,
                        'amount' => $order->amount,
                        'amount_formatted' => 'Rp ' . number_format($order->amount, 0, ',', '.'),
                        'discount' => $order->discount ?? 0,
                        'created_at' => $order->created_at?->format('d M Y'),
                        'expired_at' => $order->expired_at ? $order->expired_at->format('d M Y') : null,
                        'expired_at_full' => $order->expired_at ? $order->expired_at->translatedFormat('d F Y, H:i') : null,
                        'is_expired' => $isExpired,
                        'is_activated' => $order->isActivated(),
                        'activation_info' => !$order->isActivated() && $pkg && $pkg->duration_days
                            ? 'Masa aktif ' . $pkg->duration_days . ' hari dimulai saat booking pertama'
                            : null,
                        'remaining_days' => $remainingDays,
                        'remaining_time' => $remainingTime,
                        'remaining_classes' => $classesLeft,
                        'remaining_quota' => $order->remaining_quota ?? 0,
                        'payment_type' => $paymentType,
                        'payment_method' => $this->formatPaymentMethod($paymentType),
                    ],
                    'package' => [
                        'id' => $pkg->id ?? null,
                        'name' => $pkg->name ?? 'Package Tidak Ditemukan',
                        'description' => $pkg->description ?? '-',
                        'price' => $pkg->price ?? 0,
                        'price_formatted' => 'Rp ' . number_format($pkg->price ?? 0, 0, ',', '.'),
                        'quota' => $totalQuota,
                        'duration_days' => $pkg->duration_days ?? null,
                        'schedule_mode' => $pkg->schedule_mode ?? 'booking',
                    ],
                    'usage' => [
                        'total_quota' => $totalQuota,
                        'used' => $usedClasses,
                        'remaining' => $classesLeft,
                        'percentage' => $usagePercent,
                    ],
                    'booked_schedules' => $bookedSchedules->map(function ($cs) {
                        return [
                            'id' => $cs->id,
                            'schedule_name' => $cs->schedule->class_name ?? ($cs->schedule->schedule_label ?? '-'),
                            'day' => $cs->schedule->day ?? '-',
                            'date' => $cs->schedule->schedule_date ? Carbon::parse($cs->schedule->schedule_date)->format('d M Y') : '-',
                            'time' => $cs->schedule->class_time ? Carbon::parse($cs->schedule->class_time)->format('H:i') : '-',
                            'instructor' => $cs->schedule->instructor ?? '-',
                            'status' => $cs->status ?? 'confirmed',
                            'joined_at' => $cs->joined_at ? $cs->joined_at->format('d M Y') : '-',
                        ];
                    }),
                    'attendance_history' => $attendanceHistory->map(function ($att) {
                        return [
                            'id' => $att->id,
                            'program' => $att->program ?? '-',
                            'location' => $att->location ?? '-',
                            'check_in_at' => $att->check_in_at ? $att->check_in_at->format('d M Y, H:i') : '-',
                            'check_out_at' => $att->check_out_at ? $att->check_out_at->format('H:i') : null,
                            'duration' => $att->getFormattedDuration(),
                            'short_duration' => $att->getShortDuration(),
                            'check_in_type' => $att->check_in_type ?? '-',
                            'attendance_status' => $att->attendance_status ?? 'present',
                        ];
                    }),
                    'stats' => [
                        'total_attendance' => $attendanceHistory->count(),
                        'total_booked' => $bookedSchedules->count(),
                    ],
                ]);
            }
            
            // Normal page request → redirect to index (modal-only approach)
            return redirect()->route('member.packages.index');
            
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Paket tidak ditemukan.'], 404);
            }
            return redirect()->route('member.packages.index')
                ->with('error', 'Paket tidak ditemukan atau Anda tidak memiliki akses.');
                
        } catch (\Exception $e) {
            Log::error('Error loading package detail', [
                'order_id' => $id,
                'customer_id' => Auth::guard('customer')->id(),
                'error' => $e->getMessage()
            ]);
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal memuat detail paket.'], 500);
            }
            return redirect()->route('member.packages.index')
                ->with('error', 'Gagal memuat detail paket.');
        }
    }
    
    /**
     * ✅ API endpoint to get available packages untuk pembelian
     * For AJAX call from modal or button
     */
    public function availablePackages()
    {
        try {
            // Get all active packages yang bisa dibeli
            $packages = Package::active()
                ->orderBy('price', 'asc')
                ->get()
                ->map(function($package) {
                    return [
                        'id' => $package->id,
                        'slug' => $package->slug ?? null,
                        'name' => $package->name,
                        'description' => $package->description ?? '',
                        'price' => $package->price,
                        'price_formatted' => 'Rp ' . number_format($package->price, 0, ',', '.'),
                        'quota' => $package->quota ?? 0,
                        'duration_days' => $package->duration_days ?? 30,
                        'is_exclusive' => $package->is_exclusive ?? false,
                        'auto_apply' => $package->auto_apply ?? false,
                        'schedule_mode' => $package->schedule_mode ?? 'booking',
                        'features' => $package->features ?? [],
                    ];
                });
            
            Log::info('Available packages loaded', [
                'customer_id' => Auth::guard('customer')->id(),
                'packages_count' => $packages->count()
            ]);
            
            return response()->json([
                'success' => true,
                'packages' => $packages,
                'message' => 'Packages loaded successfully'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error loading available packages', [
                'customer_id' => Auth::guard('customer')->id(),
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat paket. Silakan coba lagi.',
                'packages' => []
            ], 500);
        }
    }
    
    /**
     * Get attendance history for an order
     */
    private function getAttendanceHistory($orderId)
    {
        return Attendance::where('order_id', $orderId)
            ->with('schedule')
            ->orderByDesc('check_in_at')
            ->limit(50)
            ->get();
    }

    /**
     * Get booked schedules for an order
     */
    private function getBookedSchedules($orderId)
    {
        return CustomerSchedule::where('order_id', $orderId)
            ->with('schedule')
            ->orderByDesc('joined_at')
            ->get();
    }
    
    /**
     * Check if customer has any previous purchase
     * 
     * @return bool
     */
    public function hasPreviousPurchase()
    {
        $customerId = Auth::guard('customer')->id();
        
        $count = Order::where('customer_id', $customerId)
            ->whereIn('status', ['paid', 'success', 'settlement', 'active'])
            ->count();
        
        return $count > 0;
    }
    
    /**
     * Get customer's package statistics
     * 
     * @return array
     */
    public function getPackageStats()
    {
        $customerId = Auth::guard('customer')->id();
        
        // ✅ MENGGUNAKAN PROPER QUERY
        $activeCount = Order::where('customer_id', $customerId)
            ->whereIn('status', ['paid', 'success', 'settlement', 'active'])
            ->where(function($query) {
                $query->whereNull('expired_at')
                      ->orWhere('expired_at', '>', Carbon::now());
            })
            ->count();
        
        $totalSpent = Order::where('customer_id', $customerId)
            ->whereIn('status', ['paid', 'success', 'settlement', 'active'])
            ->sum('amount');
        
        $totalSessions = Order::where('customer_id', $customerId)
            ->whereIn('status', ['paid', 'success', 'settlement', 'active'])
            ->where(function($query) {
                $query->whereNull('expired_at')
                      ->orWhere('expired_at', '>', Carbon::now());
            })
            ->sum('remaining_sessions');
        
        return [
            'active_packages' => $activeCount,
            'total_spent' => $totalSpent,
            'remaining_sessions' => $totalSessions,
        ];
    }

    /**
     * ✅ Method untuk cek package akan expired dalam X hari
     * 
     * @param int $days
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getExpiringSoon($days = 7)
    {
        $customerId = Auth::guard('customer')->id();
        
        return Order::where('customer_id', $customerId)
            ->whereIn('status', ['paid', 'success', 'settlement', 'active'])
            ->whereNotNull('expired_at')
            ->whereBetween('expired_at', [
                Carbon::now(),
                Carbon::now()->addDays($days)
            ])
            ->with('package')
            ->get();
    }

    /**
     * ✅ Extend package (perpanjang masa aktif)
     * 
     * @param int $orderId
     * @param int $additionalDays
     */
    public function extendPackage(Request $request, $orderId)
    {
        try {
            $customerId = Auth::guard('customer')->id();
            
            $order = Order::where('id', $orderId)
                ->where('customer_id', $customerId)
                ->firstOrFail();
            
            $additionalDays = $request->input('additional_days', 30);
            
            if ($order->expired_at) {
                // Jika sudah expired, extend dari sekarang
                if ($order->isExpired()) {
                    $newExpiredAt = Carbon::now()->addDays($additionalDays);
                } else {
                    // Jika belum expired, extend dari tanggal expired saat ini
                    $newExpiredAt = Carbon::parse($order->expired_at)->addDays($additionalDays);
                }
                
                $order->update(['expired_at' => $newExpiredAt]);
                
                Log::info('Package extended', [
                    'order_id' => $orderId,
                    'additional_days' => $additionalDays,
                    'new_expired_at' => $newExpiredAt
                ]);
                
                return response()->json([
                    'success' => true,
                    'message' => "Package berhasil diperpanjang {$additionalDays} hari",
                    'new_expired_at' => $newExpiredAt->format('d M Y')
                ]);
            }
            
            return response()->json([
                'success' => false,
                'message' => 'Package ini unlimited, tidak perlu diperpanjang'
            ], 400);
            
        } catch (\Exception $e) {
            Log::error('Error extending package', [
                'order_id' => $orderId,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperpanjang package'
            ], 500);
        }
    }
    
    /**
     * Format payment method untuk display yang user-friendly
     * 
     * @param string|null $paymentType
     * @return string
     */
    private function formatPaymentMethod($paymentType)
    {
        if (!$paymentType) {
            return 'Menunggu Pembayaran';
        }
        
        // Map Midtrans payment types ke format yang lebih readable
        $paymentMethodMap = [
            'gopay' => 'GoPay',
            'shopeepay' => 'ShopeePay',
            'qris' => 'QRIS',
            'bank_transfer' => 'Virtual Account',
            'bca_va' => 'Virtual Account BCA',
            'bni_va' => 'Virtual Account BNI',
            'bri_va' => 'Virtual Account BRI',
            'permata_va' => 'Virtual Account Permata',
            'other_va' => 'Virtual Account',
            'echannel' => 'Mandiri Bill Payment',
            'cstore' => 'Convenience Store',
            'alfamart' => 'Alfamart',
            'indomaret' => 'Indomaret',
            'akulaku' => 'Akulaku',
            'credit_card' => 'Kartu Kredit',
            'debit_card' => 'Kartu Debit',
        ];
        
        // Return mapped value atau original value dengan capitalize
        return $paymentMethodMap[strtolower($paymentType)] ?? ucwords(str_replace('_', ' ', $paymentType));
    }

    /**
     * Form pengajuan refund paket untuk member.
     */
    public function refundForm($id)
    {
        $customerId = Auth::guard('customer')->id();

        $order = Order::with('package')
            ->where('id', $id)
            ->where('customer_id', $customerId)
            ->firstOrFail();

        $service = app(RefundService::class);

        if (!$service->canRequest($order)) {
            $message = $order->refund_status
                ? 'Order ini sudah memiliki pengajuan refund (status: ' . $order->refundStatusLabel() . ').'
                : 'Order ini tidak memenuhi syarat untuk refund.';

            return redirect()->route('member.packages.index')->with('error', $message);
        }

        $suggestion = $service->prorataSuggestion($order);
        $paid = $service->paidAmount($order);

        return view('member.packages.refund', compact('order', 'suggestion', 'paid'));
    }

    /**
     * Simpan pengajuan refund dari member.
     */
    public function submitRefund(Request $request, $id)
    {
        $customerId = Auth::guard('customer')->id();

        $order = Order::where('id', $id)
            ->where('customer_id', $customerId)
            ->firstOrFail();

        $data = $request->validate([
            'refund_reason' => 'required|string|max:1000',
            'refund_bank' => 'required|string|max:100',
            'refund_account_name' => 'required|string|max:150',
            'refund_account_number' => 'required|string|max:50',
        ]);

        try {
            app(RefundService::class)->request($order, $data, 'member:' . $customerId);
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('member.packages.index')
            ->with('success', 'Pengajuan refund terkirim. Admin akan meninjau dan menghubungi kamu.');
    }

    /**
     * Tampilkan bukti transfer refund milik member (hanya pemilik order).
     */
    public function showRefundProof($id)
    {
        $customerId = Auth::guard('customer')->id();

        $order = Order::where('id', $id)
            ->where('customer_id', $customerId)
            ->firstOrFail();

        $path = (string) $order->refund_proof;

        abort_if($path === '', 404);
        abort_unless(\Illuminate\Support\Str::startsWith($path, 'refund-proofs/') && ! str_contains($path, '..'), 404);
        abort_unless(\Illuminate\Support\Facades\Storage::disk('public')->exists($path), 404);

        return \Illuminate\Support\Facades\Storage::disk('public')->response($path);
    }
}
