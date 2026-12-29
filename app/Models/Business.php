<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    protected $table = 'businesses';
    public $timestamps = false;
    protected $guarded = [];
    protected $hidden = ['api_key', 'webhook_secret'];
}
