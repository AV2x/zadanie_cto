<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesContext;
use App\Models\Booking;
use App\Services\Bookings;
use Illuminate\Http\Request;

class BookingController
{
    use ResolvesContext;

    private const RULES = ['hall_id' => 'required|integer', 'starts_at' => 'required|date', 'minutes' => 'required|integer|min:30'];

    public function index(Request $r)
    {
        return Booking::query()->where('business_id', $this->biz($r)->id)->orderBy('starts_at')->get();
    }

    public function store(Request $r, Bookings $s)
    {
        return response()->json($s->save($this->biz($r), $r->validate(self::RULES
            + ['phone' => ['required', 'regex:/^\\+\\d{10,15}$/']]), null, $r->header('Idempotency-Key')), 201);
    }

    public function update(Request $r, Bookings $s, int $id)
    {
        return response()->json($s->save($this->biz($r), $r->validate(self::RULES), $id));
    }

    public function destroy(Request $r, Bookings $s, int $id)
    {
        return response()->json($s->cancel($this->biz($r)->id, $id));
    }
}
