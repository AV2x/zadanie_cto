<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesContext;
use App\Models\Hall;
use App\Models\Tariff;
use App\Services\TariffRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HallController
{
    use ResolvesContext;

    public function save(Request $r, ?int $id = null)
    {
        $b = $this->biz($r);
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'weekdays' => 'required|array|min:1', 'weekdays.*' => 'integer|between:1,7',
            'open_min' => 'required|integer|between:0,1410|multiple_of:30',
            'close_min' => 'required|integer|gt:open_min|max:1440|multiple_of:30',
            'tariffs' => 'required|array|min:1',
            'tariffs.*.weekday' => 'nullable|integer|between:1,7',
            'tariffs.*.from_min' => 'required|integer|min:0|multiple_of:30',
            'tariffs.*.to_min' => 'required|integer|gt:tariffs.*.from_min|max:1440|multiple_of:30',
            'tariffs.*.min_minutes' => 'required|integer|min:0',
            'tariffs.*.price_per_hour' => 'required|integer|min:0',
        ]);
        abort_if(TariffRules::overlaps($d['tariffs']), 422, 'Тарифы пересекаются по времени');
        return DB::transaction(function () use ($b, $d, $id) {
            $row = ['name' => $d['name'], 'weekdays' => '{'.implode(',', array_map('intval', $d['weekdays'])).'}',
                'open_min' => $d['open_min'], 'close_min' => $d['close_min']];
            if ($id) {
                abort_unless(Hall::query()->where('business_id', $b->id)->where('id', $id)->update($row), 404);
            } else {
                $id = Hall::query()->insertGetId($row + ['business_id' => $b->id]);
            }
            Tariff::query()->where('hall_id', $id)->delete();
            foreach ($d['tariffs'] as $t) {
                Tariff::query()->insert(['business_id' => $b->id, 'hall_id' => $id,
                    'weekday' => $t['weekday'] ?? null, 'from_min' => $t['from_min'], 'to_min' => $t['to_min'],
                    'min_minutes' => $t['min_minutes'], 'price_per_hour' => $t['price_per_hour']]);
            }
            return ['id' => $id];
        });
    }

    public function tariffs(Request $r, int $id)
    {
        return Tariff::query()
            ->where(['business_id' => $this->biz($r)->id, 'hall_id' => $id])->orderBy('id')->get();
    }
}
