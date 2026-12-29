<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesContext;
use App\Models\Booking;
use App\Services\Bookings;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class MyBookingsController
{
    use ResolvesContext;

    public function index(Request $r)
    {
        return Booking::from('bookings as k')
    ->join('businesses as b', 'b.id', '=', 'k.business_id')->join('halls as h', 'h.id', '=', 'k.hall_id')
    ->where('k.phone', $this->phone($r))->orderByDesc('k.starts_at')
    ->selectRaw("k.id, b.name as company, h.name as hall, k.status, k.price,
        to_char(k.starts_at at time zone b.timezone, 'DD.MM.YYYY HH24:MI') as at,
        (k.starts_at > now() and k.status <> 'cancelled') as can_cancel")->get();
    }

    public function destroy(Request $r, Bookings $s, int $id)
    {
        $row = Booking::query()->where(['id' => $id, 'phone' => $this->phone($r)])->first();
        abort_unless($row, 404);
        abort_unless(CarbonImmutable::parse($row->starts_at)->isFuture(), 422, 'Бронь уже началась');
        return $s->cancel($row->business_id, $id);
    }
}
