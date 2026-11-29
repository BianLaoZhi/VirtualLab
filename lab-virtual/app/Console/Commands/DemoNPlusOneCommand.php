<?php

namespace App\Console\Commands;

use App\Models\Agenda;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DemoNPlusOneCommand extends Command
{
    protected $signature = 'lab:demo-nplus1';
    protected $description = 'Bandingkan jumlah query SQL dan waktu Lazy Loading (N+1) vs Eager Loading';

    public function handle(): int
    {
        $rel = method_exists(Agenda::class, 'user') ? 'user' : 'panggil';
        if (!method_exists(Agenda::class, $rel)) {
            $this->error('Relasi user() atau panggil() belum ada di model Agenda.');
            return self::FAILURE;
        }

        // 1. Lazy Loading (N+1 Problem)
        DB::flushQueryLog();
        DB::enableQueryLog();
        $t0 = microtime(true);
        $lazy = Agenda::all();
        foreach ($lazy as $a) {
            $nama = $a->{$rel}?->name;
        }
        $tLazy = round((microtime(true) - $t0) * 1000, 2);
        $qLazy = count(DB::getQueryLog());

        // 2. Eager Loading (Solusi ::with)
        DB::flushQueryLog();
        $t1 = microtime(true);
        $eager = Agenda::with($rel)->get();
        foreach ($eager as $a) {
            $nama = $a->{$rel}?->name;
        }
        $tEager = round((microtime(true) - $t1) * 1000, 2);
        $qEager = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->table(
            ['Metode', 'Jumlah Baris', 'Jumlah Query SQL', 'Waktu (ms)'],
            [
                ['Lazy Loading (Tanpa with)', $lazy->count(), $qLazy, $tLazy],
                ["Eager Loading (with('{$rel}'))", $eager->count(), $qEager, $tEager],
            ]
        );
        return self::SUCCESS;
    }
}
