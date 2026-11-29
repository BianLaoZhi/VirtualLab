<?php

namespace App\Console\Commands;

use App\Models\{Agenda, User};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SeedAgendasCommand extends Command
{
    protected $signature = 'lab:seed-agendas {jumlah=1000} {--fresh : Kosongkan tabel agendas sebelum mengisi}';
    protected $description = 'Isi data dummy agendas (default 1000) untuk demo Eager Loading vs N+1';

    public function handle(): int
    {
        $jumlah = max(1, (int) $this->argument('jumlah'));
        if ($this->option('fresh')) {
            Agenda::truncate();
            $this->warn('Tabel agendas dikosongkan.');
        }

        // Pastikan ada beberapa user agar distribusi user_id realistis saat demo N+1
        $userIds = [];
        for ($i = 1; $i <= 10; $i++) {
            $u = User::firstOrCreate(
                ['email' => "peneliti{$i}@kampus.ac.id"],
                [
                    'name'     => "Peneliti {$i}",
                    'role'     => 'mahasiswa',
                    'password' => Hash::make('rahasia123'),
                ]
            );
            $userIds[] = $u->id;
        }

        $kategori = ['Komputasi', 'Bimbingan', 'Seminar'];
        $now = now();
        $rows = [];

        for ($i = 1; $i <= $jumlah; $i++) {
            $rows[] = [
                'user_id'    => $userIds[($i - 1) % count($userIds)],
                'judul'      => "Simulasi Eksperimen #{$i}",
                'tanggal'    => $now->copy()->addDays($i % 30)->toDateString(),
                'kategori'   => $kategori[$i % 3],
                'prioritas'  => ($i % 5) + 1,
                'catatan'    => "Data uji performa ke-{$i}",
                'selesai'    => ($i % 2) === 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 250) as $chunk) {
            Agenda::insert($chunk);
        }

        $this->info("Berhasil mengisi {$jumlah} data ke tabel agendas (total sekarang: " . Agenda::count() . ').');
        return self::SUCCESS;
    }
}
