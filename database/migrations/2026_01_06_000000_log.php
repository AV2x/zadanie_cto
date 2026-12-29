<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared('ALTER TABLE outbox ADD COLUMN created_at timestamptz NOT NULL DEFAULT now();
            ALTER TABLE inbound_events ADD COLUMN booking_id bigint, ADD COLUMN status text, ADD COLUMN result text,
              ADD COLUMN repeats int NOT NULL DEFAULT 0, ADD COLUMN created_at timestamptz NOT NULL DEFAULT now();');
    }
};
