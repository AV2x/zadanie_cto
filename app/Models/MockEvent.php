<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MockEvent extends Model
{
    protected $table = 'mock_events';
    public $timestamps = false;
    protected $guarded = [];
}
