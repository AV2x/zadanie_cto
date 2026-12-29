<?php
namespace Tests\Feature;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ClientTest extends TestCase
{
    use DatabaseTransactions;

    public function test_client_cannot_cancel_foreign_booking(): void
    {
        $login = fn (string $p) => $this->postJson('/api/client/auth', ['phone' => $p, 'code' => '0000'])->json('token');
        $owner = $login('+70000000001');
        $other = $login('+70000000002');
        $id = $this->withToken($owner)->postJson('/api/public/demo/bookings',
            ['hall_id' => 1, 'starts_at' => '2030-03-05 10:00', 'minutes' => 60])->assertCreated()->json('id');
        $this->withToken($other)->deleteJson("/api/my/bookings/$id")->assertNotFound();
        $this->withToken($owner)->deleteJson("/api/my/bookings/$id")->assertOk()->assertJsonPath('status', 'cancelled');
    }
}
