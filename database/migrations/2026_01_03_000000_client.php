<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared("ALTER TABLE businesses ADD COLUMN slug text NOT NULL UNIQUE DEFAULT substr(md5(random()::text),1,10);
            CREATE TABLE client_tokens (token_hash text PRIMARY KEY, phone text NOT NULL);
            CREATE INDEX ON bookings (phone);");
    }
};
