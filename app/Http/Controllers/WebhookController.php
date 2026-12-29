<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesContext;
use App\Models\Booking;
use App\Jobs\ProcessInboundWebhook;
use App\Models\Business;
use App\Models\InboundEvent;
use App\Models\OutboxEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WebhookController
{
    use ResolvesContext;

    public function receive(Request $r, int $business)
    {
        $b = Business::query()->find($business);
        abort_unless($b && hash_equals(hash_hmac('sha256', $r->getContent(), $b->webhook_secret),
            (string) $r->header('X-Signature')), 401, 'Неверная подпись');
        $e = $r->validate(['event_id' => 'required|string', 'booking_id' => 'required|integer',
            'status' => 'required|in:confirmed,cancelled', 'occurred_at' => 'required|date']);
        $key = ['business_id' => $b->id, 'event_id' => $e['event_id']];

        // Квитанция и задание пишутся одной транзакцией: очередь лежит в той же базе.
        return DB::transaction(function () use ($b, $e, $key) {
            $event = InboundEvent::query()->where($key);
            if ((clone $event)->exists()) {
                $event->increment('repeats');
                return response()->json(['result' => 'duplicate']);
            }
            abort_unless(Booking::query()->where(['business_id' => $b->id, 'id' => $e['booking_id']])->exists(),
                404, 'Бронь не найдена');
            if (!InboundEvent::query()->insertOrIgnore($key + ['booking_id' => $e['booking_id'], 'status' => $e['status']])) {
                return response()->json(['result' => 'duplicate']); // параллельный повтор
            }
            ProcessInboundWebhook::dispatch($b->id, $e['event_id'], $e['occurred_at']);

            return response()->json(['result' => 'queued'], 202);
        });
    }

    public function log(Request $r)
    {
        $id = $this->biz($r)->id;
        return [
            'out' => OutboxEvent::query()->where('business_id', $id)->orderByDesc('created_at')->limit(20)
                ->selectRaw("id, type, sent_at, payload->>'id' as booking_id")->get(),
            'in' => InboundEvent::query()->where('business_id', $id)->orderByDesc('created_at')->limit(20)->get(),
        ];
    }
}
