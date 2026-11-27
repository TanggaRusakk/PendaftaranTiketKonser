<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Khusus Supabase (PostgreSQL). Di SQLite/MySQL (lokal & CI) migration ini tidak melakukan apa-apa.
 *
 * 1. RLS: schema public di Supabase otomatis terbuka lewat REST API (PostgREST) untuk siapa pun
 *    yang punya anon/publishable key. RLS tanpa policy menutup akses itu. Laravel tetap bisa
 *    baca/tulis karena konek sebagai role `postgres` yang punya BYPASSRLS.
 * 2. Realtime: trigger mem-broadcast ringkasan perubahan concert_tickets (tanpa NIK/email/HP)
 *    ke channel publik `concert-tickets`, yang di-subscribe frontend Vue.
 */
return new class extends Migration
{
    // shortcut: daftar tabel tetap; tabel baru dari migration berikutnya perlu ENABLE RLS sendiri.
    private array $tables = [
        'users', 'password_reset_tokens', 'sessions',
        'cache', 'cache_locks',
        'jobs', 'job_batches', 'failed_jobs',
        'migrations', 'concert_tickets',
    ];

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

        foreach ($this->tables as $table) {
            DB::statement("alter table public.\"{$table}\" enable row level security");
        }

        DB::unprepared(<<<'SQL'
            create or replace function public.broadcast_concert_ticket_change()
            returns trigger
            language plpgsql
            security definer
            set search_path = ''
            as $$
            declare
                r record;
            begin
                if tg_op = 'DELETE' then r := old; else r := new; end if;

                perform realtime.send(
                    jsonb_build_object(
                        'id', r.id,
                        'booking_code', r.booking_code,
                        'ticket_tier', r.ticket_tier,
                        'quantity', r.quantity,
                        'status', r.status
                    ),
                    tg_op,             -- event: INSERT / UPDATE / DELETE
                    'concert-tickets', -- topic (nama channel)
                    false              -- channel publik
                );
                return null;
            end;
            $$;

            -- Hanya untuk trigger, jangan bisa dipanggil lewat /rest/v1/rpc.
            revoke execute on function public.broadcast_concert_ticket_change() from public, anon, authenticated;

            create trigger concert_tickets_broadcast
            after insert or update or delete on public.concert_tickets
            for each row execute function public.broadcast_concert_ticket_change();
        SQL);
    }

    public function down(): void
    {
        if (! $this->isSupabase()) {
            return;
        }

        DB::unprepared(<<<'SQL'
            drop trigger if exists concert_tickets_broadcast on public.concert_tickets;
            drop function if exists public.broadcast_concert_ticket_change();
        SQL);

        foreach ($this->tables as $table) {
            DB::statement("alter table public.\"{$table}\" disable row level security");
        }
    }
};
