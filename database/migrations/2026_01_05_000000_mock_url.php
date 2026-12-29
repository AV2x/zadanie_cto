<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (!app()->isProduction()) {
            DB::table('businesses')->whereNull('webhook_url')->update(['webhook_url' => 'http://app:8000/api/mock-crm']);
        }
    }
};
