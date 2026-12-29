<?php
namespace App\Jobs;

use App\Models\Business;
use App\Models\OutboxEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

/** Доставка at-least-once: получатель отсеивает дубли по event_id. */
class DeliverWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 8;

    public function __construct(public string $eventId) {}

    public function backoff(): array
    {
        return [10, 20, 40, 80, 160, 320, 640];
    }

    public function handle(): void
    {
        $event = OutboxEvent::query()->where('id', $this->eventId)->whereNull('sent_at')->first();
        if (!$event) return;
        $b = Business::query()->find($event->business_id);
        if (!$b->webhook_url) return;
        $body = json_encode(['event_id' => $event->id, 'type' => $event->type, 'data' => json_decode($event->payload)]);
        Http::timeout(5)->withHeaders(['X-Signature' => hash_hmac('sha256', $body, $b->webhook_secret)])
            ->withBody($body, 'application/json')->post($b->webhook_url)->throw();
        OutboxEvent::query()->where('id', $event->id)->update(['sent_at' => now()]);
    }
}
