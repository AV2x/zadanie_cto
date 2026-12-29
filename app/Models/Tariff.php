<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tariff extends Model
{
    protected $table = 'tariffs';
    public $timestamps = false;
    protected $guarded = [];

    public function hall(): BelongsTo
    {
        return $this->belongsTo(Hall::class);
    }
}
