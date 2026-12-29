<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesContext;
use App\Models\Business;
use App\Models\ClientToken;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuthController
{
    use ResolvesContext;

    public function admin(Request $r)
    {
        $d = $r->validate(['phone' => ['required', 'regex:/^\+\d{10,15}$/'], 'code' => 'required|string',
            'business' => 'nullable|string|max:100']);
        abort_unless(!app()->isProduction() && $d['code'] === '0000', 422, 'Неверный код');
        $b = Business::query()->where('admin_phone', $d['phone'])->first();
        if (!$b) {
            abort_if(empty($d['business']), 422, 'Укажите название бизнеса для регистрации');
            Business::query()->insert(['name' => $d['business'], 'admin_phone' => $d['phone'],
                'timezone' => 'Europe/Moscow',
                'webhook_url' => app()->isProduction() ? null : 'http://app:8000/api/mock-crm', 'api_key' => Str::random(40), 'webhook_secret' => Str::random(40)]);
            $b = Business::query()->where('admin_phone', $d['phone'])->first();
    }
    return ['key' => $b->api_key, 'name' => $b->name];
    }

    public function client(Request $r)
    {
        $d = $r->validate(['phone' => ['required', 'regex:/^\+\d{10,15}$/'], 'code' => 'required|string']);
        abort_unless(!app()->isProduction() && $d['code'] === '0000', 422, 'Неверный код');
        $token = Str::random(40);
        ClientToken::query()->insert(['token_hash' => hash('sha256', $token), 'phone' => $d['phone']]);
        return ['token' => $token];
    }

    public function me(Request $r)
    {
        return ['slug' => $this->biz($r)->slug];
    }
}
