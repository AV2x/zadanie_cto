<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesContext;
use App\Models\Business;
use Illuminate\Http\Request;

class BusinessController
{
    use ResolvesContext;

    public function show(Request $r)
    {
        $b = $this->biz($r);
        return ['name' => $b->name, 'timezone' => $b->timezone, 'slug' => $b->slug, 'webhook_url' => $b->webhook_url];
    }

    public function update(Request $r)
    {
        $b = $this->biz($r);
        Business::query()->where('id', $b->id)->update($r->validate([
            'name' => 'required|string|max:100', 'timezone' => 'required|timezone:all',
            'webhook_url' => 'nullable|url|max:500']));
        return $this->show($r);
    }
}
