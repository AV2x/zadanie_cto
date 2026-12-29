<?php
namespace App\Services;

use App\Models\Tariff;
use Carbon\CarbonImmutable;

class Pricing
{
    /** Цена в копейках. Шаг 30 минут; $start в поясе бизнеса. */
    public function quote(int $hallId, CarbonImmutable $start, int $minutes): int
    {
        return intdiv(array_sum($this->rates($hallId, $start, $minutes)), 2);
    }

    /** Из чего сложилась цена: соседние получасы с одной ставкой объединены. */
    public function breakdown(int $hallId, CarbonImmutable $start, int $minutes): array
    {
        $parts = [];
        foreach ($this->rates($hallId, $start, $minutes) as $m => $rate) {
            $i = count($parts) - 1;
            if ($i >= 0 && $parts[$i]['rate'] === $rate) $parts[$i]['to'] = $m + 30;
            else $parts[] = ['from' => $m, 'to' => $m + 30, 'rate' => $rate];
        }
        return ['price' => $this->quote($hallId, $start, $minutes), 'parts' => $parts];
    }

    /** @return array<int,int> минута от полуночи => ставка за час */
    private function rates(int $hallId, CarbonImmutable $start, int $minutes): array
    {
        $rules = Tariff::query()->where('hall_id', $hallId)
            ->where('min_minutes', '<=', $minutes)
            ->where(fn ($q) => $q->whereNull('weekday')->orWhere('weekday', $start->dayOfWeekIso))
            ->orderByDesc('min_minutes')->orderByRaw('weekday NULLS LAST')->orderByDesc('id')->get();
        $from = $start->hour * 60 + $start->minute;
        $rates = [];
        for ($m = $from; $m < $from + $minutes; $m += 30) {
            $rule = $rules->first(fn ($r) => $r->from_min <= $m && $m < $r->to_min);
            abort_unless($rule, 422, 'Нет тарифа на это время');
            $rates[$m] = $rule->price_per_hour;
        }
        return $rates;
    }
}
