<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesContext;
use App\Models\Booking;
use App\Models\Hall;
use Illuminate\Http\Request;

class CalendarController
{
    use ResolvesContext;

    public function show(Request $r)
    {
        $b = $this->biz($r);
        $date = $r->validate(['date' => 'required|date_format:Y-m-d'])['date'];
        $tz = $b->timezone;
        return [
            'halls' => Hall::query()->where('business_id', $b->id)->orderBy('id')->get(),
            'bookings' => Booking::query()->where('business_id', $b->id)->where('status', '<>', 'cancelled')
                ->whereRaw('(starts_at at time zone ?)::date = ?', [$tz, $date])
                ->selectRaw('id, hall_id, phone, price, status,
                    (extract(epoch from (starts_at at time zone ?) - ?::timestamp) / 60)::int as from_min,
                    (extract(epoch from (ends_at at time zone ?) - ?::timestamp) / 60)::int as to_min',
                    [$tz, $date, $tz, $date])->get(),
        ];
    }
}
