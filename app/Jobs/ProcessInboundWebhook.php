<?php
namespace App\Jobs;

use App\Models\Booking;
use App\Models\InboundEvent;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/** Применяет входящее событие. Повторный запуск безопасен: обработанное пропускается. */
class ProcessInboundWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public int $businessId, public string $eventId, public string $occurredAt) {}

    public function backoff(): array
    {
        return [5, 15, 60, 300];
    }

    public function handle(): void
    {
        DB::transaction(function () {
            $query = InboundEvent::query()->where(['business_id' => $this->businessId, 'event_id' => $this->eventId]);
            $event = (clone $query)->lockForUpdate()->first();
            if (!$event || $event->result) return;

            $bookings = Booking::query()->where(['business_id' => $this->businessId, 'id' => $event->booking_id]);
            $booking = (clone $bookings)->lockForUpdate()->first();
            if (!$booking) return;

            $at = Carbon::parse($this->occurredAt);
            // отмена окончательна, устаревшие события не применяются
            $stale = $booking->status === 'cancelled' || ($booking->external_at && $at->lte($booking->external_at));
            if (!$stale) $bookings->update(['status' => $event->status, 'external_at' => $at->toIso8601String()]);

            $query->update(['result' => $stale ? 'ignored' : 'applied']);
        });
    }
}
