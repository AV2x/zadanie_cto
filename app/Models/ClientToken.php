<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientToken extends Model
{
    protected $table = 'client_tokens';
    public $timestamps = false;
    protected $guarded = [];
    public $incrementing = false;
    protected $keyType = 'string';
    protected $primaryKey = 'token_hash';
}
