<?php
namespace Tests\Feature;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use DatabaseTransactions;

    private function book(string $time)
    {
        return $this->withHeaders(['X-Api-Key' => 'demo-key'])->postJson('/api/bookings',
            ['hall_id' => 1, 'starts_at' => "2030-03-04 $time", 'minutes' => 120, 'phone' => '+70000000000']);
    }

    public function test_price_across_two_tariffs(): void
    {
        $this->book('17:00')->assertCreated()->assertJsonPath('price', 250000);
    }

    public function test_overlap_is_rejected_and_adjacent_is_allowed(): void
    {
        $this->book('10:00')->assertCreated();
        $this->book('11:00')->assertStatus(409);
        $this->book('12:00')->assertCreated();
    }
}
