<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<SQL
        CREATE EXTENSION IF NOT EXISTS btree_gist;
        CREATE TABLE businesses (id bigserial PRIMARY KEY, name text NOT NULL, timezone text NOT NULL,
          api_key text UNIQUE NOT NULL, webhook_url text, webhook_secret text NOT NULL);
        CREATE TABLE halls (id bigserial PRIMARY KEY, business_id bigint NOT NULL REFERENCES businesses,
          name text NOT NULL, weekdays int[] NOT NULL, open_min int NOT NULL, close_min int NOT NULL,
          UNIQUE (id, business_id));
        CREATE TABLE tariffs (id bigserial PRIMARY KEY, business_id bigint NOT NULL, hall_id bigint NOT NULL,
          weekday int, from_min int NOT NULL, to_min int NOT NULL, min_minutes int NOT NULL DEFAULT 0,
          price_per_hour int NOT NULL CHECK (price_per_hour >= 0),
          FOREIGN KEY (hall_id, business_id) REFERENCES halls (id, business_id));
        CREATE TABLE bookings (id bigserial PRIMARY KEY, business_id bigint NOT NULL, hall_id bigint NOT NULL,
          phone text NOT NULL, starts_at timestamptz NOT NULL, ends_at timestamptz NOT NULL,
          status text NOT NULL DEFAULT 'new' CHECK (status IN ('new','confirmed','cancelled')),
          price int NOT NULL, idempotency_key text, external_at timestamptz,
          CHECK (ends_at > starts_at),
          FOREIGN KEY (hall_id, business_id) REFERENCES halls (id, business_id),
          UNIQUE (business_id, idempotency_key),
          CONSTRAINT no_overlap EXCLUDE USING gist (hall_id WITH =, tstzrange(starts_at, ends_at) WITH &&)
            WHERE (status <> 'cancelled'));
        CREATE TABLE outbox (id uuid PRIMARY KEY, business_id bigint NOT NULL, type text NOT NULL,
          payload jsonb NOT NULL, sent_at timestamptz);
        CREATE TABLE inbound_events (business_id bigint, event_id text, PRIMARY KEY (business_id, event_id));
        SQL);
    }
};
