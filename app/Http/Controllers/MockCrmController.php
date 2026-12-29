<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesContext;
use App\Models\Business;
use App\Models\MockEvent;
use Illuminate\Http\Request;

class MockCrmController
{
    use ResolvesContext;

    public function receive(Request $r)
    {
        $b = Business::query()->find((int) $r->input('data.business_id'));
        abort_unless($b && hash_equals(hash_hmac('sha256', $r->getContent(), $b->webhook_secret),
            (string) $r->header('X-Signature')), 401);
        MockEvent::query()->insert(['body' => $r->getContent()]);
        return ['ok' => true];
    }

    public function events(Request $r)
    {
        return MockEvent::query()->whereRaw("body->'data'->>'business_id' = ?", [(string) $this->biz($r)->id])
            ->orderByDesc('id')->limit(30)->pluck('body')->map(fn ($b) => json_decode($b));
    }

    public function sign(Request $r)
    {
        $b = $this->biz($r);
        return ['business' => $b->id, 'signature' => hash_hmac('sha256', $r->getContent(), $b->webhook_secret)];
    }
}
