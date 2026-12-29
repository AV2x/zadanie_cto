<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesContext;
use App\Models\Hall;
use App\Services\Pricing;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class QuoteController
{
    use ResolvesContext;

    public function admin(Request $r, Pricing $pricing)
    {
        return $this->quote($r, $pricing, $this->biz($r));
    }

    public function public(Request $r, Pricing $pricing, string $slug)
    {
        return $this->quote($r, $pricing, $this->company($slug));
    }

    private function quote(Request $r, Pricing $pricing, object $b): array
    {
        $d = $r->validate(['hall_id' => 'required|integer', 'starts_at' => 'required|date',
            'minutes' => 'required|integer|min:30|max:1440|multiple_of:30']);
        abort_unless(Hall::query()->where('business_id', $b->id)->find($d['hall_id']), 404, 'Зал не найден');
        $start = CarbonImmutable::parse($d['starts_at'], $b->timezone);
        return $pricing->breakdown((int) $d['hall_id'], $start, (int) $d['minutes']);
    }
}
