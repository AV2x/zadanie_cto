<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InboundEvent extends Model
{
    protected $table = 'inbound_events';
    public $timestamps = false;
    protected $guarded = [];
    public $incrementing = false;
    protected $keyType = 'string';
}
