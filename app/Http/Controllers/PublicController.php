<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesContext;
use App\Models\Booking;
use App\Models\Hall;
use App\Services\Bookings;
use App\Services\Pricing;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PublicController
{
    use ResolvesContext;

    public function show(string $slug)
    {
        $b = $this->company($slug);
        return ['name' => $b->name,
            'halls' => Hall::query()->where('business_id', $b->id)->orderBy('id')->get(['id', 'name'])];
    }

    public function slots(Request $r, Pricing $pricing, string $slug)
    {
        $b = $this->company($slug);
        $d = $r->validate(['hall_id' => 'required|integer', 'date' => 'required|date_format:Y-m-d',
            'minutes' => 'required|integer|min:30|max:1440|multiple_of:30']);
        $hall = Hall::query()->where('business_id', $b->id)->find($d['hall_id']);
        abort_unless($hall, 404);
        $day = CarbonImmutable::parse($d['date'], $b->timezone);
        if (!in_array((string) $day->dayOfWeekIso, explode(',', trim($hall->weekdays, '{}')))) return [];
        $busy = Booking::query()->where('hall_id', $hall->id)->where('status', '<>', 'cancelled')
            ->where('starts_at', '<', $day->addDay()->toIso8601String())
            ->where('ends_at', '>', $day->toIso8601String())->get();
        $slots = [];
        for ($m = $hall->open_min; $m + $d['minutes'] <= $hall->close_min; $m += 30) {
            $start = $day->setTime(intdiv($m, 60), $m % 60);
            $end = $start->addMinutes((int) $d['minutes']);
            if ($start->isPast() || $busy->contains(fn ($x) => CarbonImmutable::parse($x->starts_at) < $end
                && CarbonImmutable::parse($x->ends_at) > $start)) continue;
            try {
                $slots[] = ['time' => $start->format('H:i'),
                    'price' => $pricing->quote($hall->id, $start, (int) $d['minutes'])];
            } catch (HttpException) {
                // нет тарифа: слот не предлагаем
            }
    }
    return $slots;
    }

    public function book(Request $r, Bookings $s, string $slug)
    {
        $b = $this->company($slug);
        $p = $this->phone($r);
        $d = $r->validate(['hall_id' => 'required|integer', 'starts_at' => 'required|date_format:Y-m-d H:i',
            'minutes' => 'required|integer|min:30']);
        abort_unless(CarbonImmutable::parse($d['starts_at'], $b->timezone)->isFuture(), 422, 'Это время уже прошло');
        $key = $r->header('Idempotency-Key');
        // ключ привязан к телефону, чтобы по чужому ключу нельзя было получить чужую бронь
        return response()->json($s->save($b, $d + ['phone' => $p], null, $key ? "$p:$key" : null), 201);
    }
}
