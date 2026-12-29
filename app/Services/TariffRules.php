<?php
namespace App\Services;

class TariffRules
{
    /** Конфликт: тот же день и порог длительности, а интервалы накладываются. */
    public static function overlaps(array $tariffs): bool
    {
        $last = [];
        usort($tariffs, fn ($a, $b) => $a['from_min'] <=> $b['from_min']);
        foreach ($tariffs as $t) {
            $group = ($t['weekday'] ?? 'any').':'.$t['min_minutes'];
            if ($t['from_min'] < ($last[$group] ?? 0)) return true;
            $last[$group] = $t['to_min'];
        }
        return false;
    }
}
