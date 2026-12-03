<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Khusus Supabase (PostgreSQL). Di SQLite/MySQL (lokal & CI) migration ini tidak melakukan apa-apa.
 *
 * Realtime mengikuti materi: aktifkan Realtime pada sebuah tabel (publication supabase_realtime),
 * lalu browser subscribe `postgres_changes`. Bedanya, tabel yang dipantau bukan concert_tickets
 * (isinya NIK, email, HP, dan RLS menutupnya dari browser), melainkan tabel kecil ticket_activity
 * yang hanya berisi jumlah tiket dan jenis perubahan terakhir. Trigger mengisinya.
 * Postgres Changes menghormati RLS, jadi concert_tickets tetap tidak terkirim ke browser.
 */
return new class extends Migration
{
    private function isSupabase(): bool
    {
        return DB::getDriverName() === 'pgsql'
            && DB::selectOne("select exists (select 1 from pg_namespace where nspname = 'realtime') as ok")->ok;
    }

    public function up(): void
    {
        if (! $this->isSupabase()) {
            return;
        }

        DB::unprepared(<<<'SQL'
            -- Cara lama (Broadcast lewat trigger) diganti.
            drop trigger if exists concert_tickets_broadcast on public.concert_tickets;
            drop function if exists public.broadcast_concert_ticket_change();

            create table public.ticket_activity (
                id smallint primary key default 1 check (id = 1),
                total integer not null default 0,
                last_event text,
                updated_at timestamptz not null default now()
            );
            insert into public.ticket_activity (id, total) values (1, (select count(*) from public.concert_tickets));

            -- RLS menyala. Data di tabel ini sengaja publik (hanya angka), jadi anon boleh membaca.
            alter table public.ticket_activity enable row level security;
            create policy "Publik boleh membaca ringkasan tiket"
                on public.ticket_activity for select to anon, authenticated
                using (true);
            grant select on public.ticket_activity to anon, authenticated;

            create function public.sync_ticket_activity()
            returns trigger
            language plpgsql
            security definer
            set search_path = ''
            as $$
            begin
                update public.ticket_activity
                set total = (select count(*) from public.concert_tickets),
                    last_event = tg_op,
                    updated_at = now()
                where id = 1;
                return null;
            end;
            $$;
            -- Hanya untuk trigger, jangan bisa dipanggil lewat /rest/v1/rpc.
            revoke execute on function public.sync_ticket_activity() from public, anon, authenticated;

            create trigger concert_tickets_activity
            after insert or update or delete on public.concert_tickets
            for each statement execute function public.sync_ticket_activity();

            -- "Enable Realtime" pada tabel (di dashboard: Table Editor -> Enable Realtime).
            alter publication supabase_realtime add table public.ticket_activity;
        SQL);
    }

    public function down(): void
    {
        if (! $this->isSupabase()) {
            return;
        }

        DB::unprepared(<<<'SQL'
            drop trigger if exists concert_tickets_activity on public.concert_tickets;
            drop function if exists public.sync_ticket_activity();
            drop table if exists public.ticket_activity;
        SQL);
    }
};
