<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('businesses')->exists()) return;
        $b = DB::table('businesses')->insertGetId(['name' => 'Demo', 'slug' => 'demo', 'admin_phone' => '+79990000000', 'timezone' => 'Europe/Moscow',
            'api_key' => 'demo-key', 'webhook_secret' => 'demo-secret',
            'webhook_url' => 'http://app:8000/api/mock-crm']);
        for ($i = 1; $i <= 30; $i++) {
            $h = DB::table('halls')->insertGetId(['business_id' => $b, 'name' => "Зал $i",
                'weekdays' => '{1,2,3,4,5,6,7}', 'open_min' => 540, 'close_min' => 1380]);
            foreach ([[540, 1080, 100000], [1080, 1380, 150000]] as [$from, $to, $price])
                DB::table('tariffs')->insert(['business_id' => $b, 'hall_id' => $h,
                    'from_min' => $from, 'to_min' => $to, 'price_per_hour' => $price]);
        }
        // примеры броней на сегодня, чтобы календарь не был пустым
        $today = now('Europe/Moscow')->startOfDay();
        foreach ([[1, 10, 2, 'confirmed', 200000], [2, 13, 1, 'new', 100000], [3, 17, 2, 'new', 250000]] as [$n, $hour, $len, $status, $price]) {
            $hall = DB::table('halls')->where('business_id', $b)->where('name', "Зал $n")->value('id');
            DB::table('bookings')->insert(['business_id' => $b, 'hall_id' => $hall, 'phone' => '+79991112233',
                'starts_at' => $today->copy()->setTime($hour, 0)->toIso8601String(),
                'ends_at' => $today->copy()->setTime($hour + $len, 0)->toIso8601String(),
                'status' => $status, 'price' => $price]);
        }
    }
}
