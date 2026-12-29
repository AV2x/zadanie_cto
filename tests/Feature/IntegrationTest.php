<?php
namespace Tests\Feature;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class IntegrationTest extends TestCase
{
    use DatabaseTransactions;

    private function book(): int
    {
        return $this->withHeaders(['X-Api-Key' => 'demo-key'])->postJson('/api/bookings',
            ['hall_id' => 1, 'starts_at' => '2030-03-06 10:00', 'minutes' => 60, 'phone' => '+70000000000'])
            ->assertCreated()->json('id');
    }

    public function test_webhook_signature_and_duplicates(): void
    {
        $id = $this->book();
        $biz = \DB::table('businesses')->where('slug', 'demo')->value('id');
        $data = ['event_id' => 'test-'.uniqid(), 'booking_id' => $id, 'status' => 'confirmed',
            'occurred_at' => '2030-01-01T00:00:00Z'];
        $sig = hash_hmac('sha256', json_encode($data), 'demo-secret');
        $this->postJson("/api/webhooks/$biz", $data, ['X-Signature' => 'bad'])->assertUnauthorized();
        $this->postJson("/api/webhooks/$biz", $data, ['X-Signature' => $sig])->assertStatus(202);
        $this->assertDatabaseHas('bookings', ['id' => $id, 'status' => 'confirmed']);
        $this->postJson("/api/webhooks/$biz", $data, ['X-Signature' => $sig])->assertJsonPath('result', 'duplicate');
    }

    public function test_other_company_cannot_cancel(): void
    {
        $id = $this->book();
        $key = $this->postJson('/api/auth', ['phone' => '+70000000009', 'code' => '0000', 'business' => 'B'])->json('key');
        $this->withHeaders(['X-Api-Key' => $key])->deleteJson("/api/bookings/$id")->assertNotFound();
    }
}
