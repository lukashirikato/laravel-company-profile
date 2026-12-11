<?php

namespace App\Console\Commands;

use App\Models\CustomerSchedule;
use App\Services\MemberNotifier;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendClassReminders extends Command
{
    protected $signature = 'bookings:send-class-reminders {--dry-run : Tampilkan target tanpa mengirim}';

    protected $description = 'Kirim reminder WhatsApp + in-app H-1 dan 2 jam sebelum kelas';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $whatsapp = new WhatsAppService();

        $sent24 = $this->sendH1Reminders($whatsapp, $dryRun);
        $sent2 = $this->sendTwoHourReminders($whatsapp, $dryRun);

        $prefix = $dryRun ? '[dry-run] ' : '';
        $this->info("{$prefix}Reminder H-1: {$sent24}, reminder 2 jam: {$sent2}");

        return Command::SUCCESS;
    }

    private function sendH1Reminders(WhatsAppService $whatsapp, bool $dryRun): int
    {
        $tomorrow = Carbon::tomorrow()->toDateString();
        $windowStart = now()->addHours(12);
        $windowEnd = now()->addDay();

        $bookings = CustomerSchedule::with(['customer', 'schedule.classModel'])
            ->where('status', 'confirmed')
            ->whereNull('reminder_24h_sent_at')
            ->whereHas('schedule', fn ($q) => $q->whereDate('schedule_date', $tomorrow))
            ->get();

        $count = 0;

        foreach ($bookings as $booking) {
            $schedule = $booking->schedule;
            $customer = $booking->customer;

            if (! $schedule || ! $customer) {
                continue;
            }

            $start = $schedule->getClassStartTime();

            if (! $start || $start->isPast() || $start->lt($windowStart) || $start->gt($windowEnd)) {
                continue;
            }

            $payload = $this->buildPayload($booking, $start, 'besok');

            if ($dryRun) {
                $this->line("[dry-run H-1] booking #{$booking->id} -> {$customer->name} @ {$start->format('d M Y H:i')}");
                $count++;
                continue;
            }

            $this->sendWhatsApp(
                $whatsapp,
                $customer,
                $payload,
                'sendClassReminderNotification',
                'H-1'
            );

            $booking->forceFill(['reminder_24h_sent_at' => now()])->save();

            MemberNotifier::push(
                $customer,
                'Kelas besok',
                sprintf(
                    '%s besok pukul %s. Yuk hadir 10 menit lebih awal!',
                    $payload['class_name'],
                    $payload['class_time']
                ),
                route('member.my-classes'),
                'reminder'
            );

            $count++;
        }

        return $count;
    }

    private function sendTwoHourReminders(WhatsAppService $whatsapp, bool $dryRun): int
    {
        $today = Carbon::today()->toDateString();
        $now = now();
        $limit = now()->addHours(2);

        $bookings = CustomerSchedule::with(['customer', 'schedule.classModel'])
            ->where('status', 'confirmed')
            ->whereNull('reminder_2h_sent_at')
            ->whereHas('schedule', fn ($q) => $q->whereDate('schedule_date', $today))
            ->get();

        $count = 0;

        foreach ($bookings as $booking) {
            $schedule = $booking->schedule;
            $customer = $booking->customer;

            if (! $schedule || ! $customer) {
                continue;
            }

            $start = $schedule->getClassStartTime();

            if (! $start || $start->isPast() || $start->gt($limit)) {
                continue;
            }

            $payload = $this->buildPayload($booking, $start, '2 jam lagi');

            if ($dryRun) {
                $this->line("[dry-run 2h] booking #{$booking->id} -> {$customer->name} @ {$start->format('d M Y H:i')}");
                $count++;
                continue;
            }

            $this->sendWhatsApp(
                $whatsapp,
                $customer,
                $payload,
                null,
                '2 jam'
            );

            $booking->forceFill(['reminder_2h_sent_at' => now()])->save();

            MemberNotifier::push(
                $customer,
                'Kelas mulai sebentar lagi',
                sprintf(
                    '%s dimulai pukul %s. Segera bersiap!',
                    $payload['class_name'],
                    $payload['class_time']
                ),
                route('member.my-classes'),
                'reminder'
            );

            $count++;
        }

        return $count;
    }

    private function buildPayload(CustomerSchedule $booking, Carbon $start, string $when): array
    {
        $schedule = $booking->schedule;
        $classModel = $schedule?->classModel;

        return [
            'customer_name' => $booking->customer?->name ?? 'Member',
            'class_name' => $classModel?->class_name ?? $schedule?->schedule_label ?? 'Class',
            'class_time' => $start->format('H:i'),
            'location' => $classModel?->location ?? 'FTM Society',
            'instructor_name' => $schedule?->instructor ?? 'FTM Coach',
            'when' => $when,
        ];
    }

    private function sendWhatsApp(
        WhatsAppService $whatsapp,
        $customer,
        array $payload,
        ?string $method,
        string $label
    ): void {
        if (! $customer->phone_number) {
            return;
        }

        if (property_exists($customer, 'notify_whatsapp_booking') && $customer->notify_whatsapp_booking === false) {
            return;
        }

        try {
            if ($method === null) {
                $message = sprintf(
                    "Halo %s,\n\nKelas *%s* akan dimulai pukul *%s* (2 jam lagi).\nLokasi: %s\nInstruktur: %s\n\nSegera bersiap dan hadir tepat waktu.\n\nFTM Fitness Society",
                    $payload['customer_name'],
                    $payload['class_name'],
                    $payload['class_time'],
                    $payload['location'],
                    $payload['instructor_name']
                );

                $result = $whatsapp->send($customer->phone_number, $message, ['priority' => 'high']);
            } else {
                $result = $whatsapp->{$method}($customer->phone_number, $payload);
            }

            if (! ($result['success'] ?? false)) {
                Log::warning('Class reminder not sent', [
                    'customer_id' => $customer->id,
                    'label' => $label,
                    'message' => $result['message'] ?? null,
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('Class reminder error', [
                'customer_id' => $customer->id,
                'label' => $label,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
