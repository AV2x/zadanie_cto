<?php
namespace App\Http\Controllers\Concerns;

use App\Models\Business;
use App\Models\ClientToken;
use Illuminate\Http\Request;

/** Кто делает запрос: компания по API-ключу или ссылке, клиент по токену. */
trait ResolvesContext
{
    protected function biz(Request $r): object
    {
        $b = Business::query()->where('api_key', (string) $r->header('X-Api-Key'))->first();
        abort_unless($b, 401);
        return $b;
    }

    protected function company(string $slug): object
    {
        $b = Business::query()->where('slug', $slug)->first();
        abort_unless($b, 404, 'Компания не найдена');
        return $b;
    }

    protected function phone(Request $r): string
    {
        $p = ClientToken::query()->where('token_hash', hash('sha256', (string) $r->bearerToken()))->value('phone');
        abort_unless($p, 401, 'Войдите по телефону');
        return $p;
    }
}
