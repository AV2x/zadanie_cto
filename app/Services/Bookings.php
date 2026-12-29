<?php
namespace App\Services;

use App\Jobs\DeliverWebhook;
use App\Models\Booking;
use App\Models\Hall;
use App\Models\OutboxEvent;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Bookings
{
    public function __construct(private Pricing $pricing) {}

    /** Создание ($id = null) и перенос. */
    public function save(object $biz, array $d, ?int $id = null, ?string $key = null): object
    {
        if ($key && $old = $this->byKey($biz->id, $key)) return $old;
        $hall = Hall::query()->where('business_id', $biz->id)->find($d['hall_id']);
        abort_unless($hall, 404, 'Зал не найден');
        $start = CarbonImmutable::parse($d['starts_at'], $biz->timezone)->setTimezone($biz->timezone);
        $minutes = (int) $d['minutes'];
        $from = $start->hour * 60 + $start->minute;
        $days = array_map('intval', explode(',', trim($hall->weekdays, '{}')));
        abort_unless($minutes > 0 && $minutes % 30 === 0 && $from % 30 === 0 && $start->second === 0
            && in_array($start->dayOfWeekIso, $days) && $from >= $hall->open_min
            && $from + $minutes <= $hall->close_min, 422, 'Время недоступно');

        $row = ['hall_id' => $hall->id, 'starts_at' => $start->toIso8601String(),
            'ends_at' => $start->addMinutes($minutes)->toIso8601String(),
            'price' => $this->pricing->quote($hall->id, $start, $minutes)];
        try {
            return DB::transaction(function () use ($biz, $d, $id, $key, $row) {
                $isNew = $id === null;
                if ($id) {
                    $n = Booking::query()->where('business_id', $biz->id)->where('id', $id)
                        ->where('status', '<>', 'cancelled')->update($row);
                    abort_unless($n, 404, 'Активная бронь не найдена');
                } else {
                    $id = Booking::query()->insertGetId($row + [
                        'business_id' => $biz->id, 'phone' => $d['phone'], 'idempotency_key' => $key]);
                }
                return $this->emit($biz->id, $id, $isNew ? 'booking.created' : 'booking.updated');
            });
        } catch (QueryException $e) {
            if ($key && $old = $this->byKey($biz->id, $key)) return $old;
            abort_if($e->getCode() === '23P01', 409, 'Время уже занято');
            throw $e;
        }
    }

    public function cancel(int $bizId, int $id): object
    {
        return DB::transaction(function () use ($bizId, $id) {
            $q = Booking::query()->where('business_id', $bizId)->where('id', $id);
            $b = (clone $q)->lockForUpdate()->first();
            abort_unless($b, 404);
            if ($b->status === 'cancelled') return $b;
            $q->update(['status' => 'cancelled']);
            return $this->emit($bizId, $id, 'booking.cancelled');
        });
    }

    private function byKey(int $bizId, string $key): ?object
    {
        return Booking::query()->where(['business_id' => $bizId, 'idempotency_key' => $key])->first();
    }

    private function emit(int $bizId, int $id, string $type): object
    {
        $b = Booking::query()->find($id);
        $eventId = (string) Str::uuid();
        OutboxEvent::query()->insert(['id' => $eventId, 'business_id' => $bizId,
            'type' => $type, 'payload' => json_encode($b)]);
        // очередь в той же базе: задание фиксируется вместе с бронью
        DeliverWebhook::dispatch($eventId);
        return $b;
    }
}
