<?php

namespace App\Http\Controllers;

use App\Models\{RiwayatHitung, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{File, Hash};
use Symfony\Component\Process\Process;

class SolverController extends Controller
{
    public function solve(Request $req)
    {
        $v = $req->validate([
            'mode'   => 'required|in:eval,root,integral',
            'method' => 'nullable|in:riemann,trapesium,simpson',
            'expr'   => 'required|string|max:150',
            'x0'     => 'required|numeric',
            'xn'     => 'nullable|numeric',
            'steps'  => 'required|integer|min:4|max:100',
        ]);
        $metode  = $v['method'] ?? 'simpson';
        $xn      = $v['xn'] ?? ($v['x0'] + 5);
        $relPlot = 'plots/plot_' . uniqid() . '.png';
        $absPlot = storage_path('app/public/' . $relPlot);
        File::ensureDirectoryExists(dirname($absPlot));

        $proc = new Process([
            env('PYTHON_BINARY', 'python'),
            base_path('python_engine/math_solver.py'),
            '--mode=' . $v['mode'],
            '--method=' . $metode,
            '--expr=' . $v['expr'],
            '--x0=' . $v['x0'],
            '--xn=' . $xn,
            '--steps=' . $v['steps'],
            '--plot-out=' . $absPlot,
        ]);
        $proc->setTimeout(25);
        $proc->run();
        $out = json_decode($proc->getOutput(), true);
        if (!$proc->isSuccessful() || isset($out['error'])) {
            return response()->json(['error' => $out['error'] ?? (trim($proc->getErrorOutput()) ?: 'Error Python')], 422);
        }
        $out['plot_url'] = url('api/plots/' . basename($relPlot));

        $u = $req->user() ?? User::firstOrCreate(
            ['email' => 'mahasiswa@kampus.ac.id'],
            ['name' => 'Mahasiswa Riset', 'password' => Hash::make('rahasia123')]
        );
        $log = RiwayatHitung::create([
            'user_id'       => $u->id,
            'mode'          => $v['mode'] === 'integral' ? "int:$metode" : $v['mode'],
            'ekspresi'      => $v['expr'],
            'x0'            => $v['x0'],
            'xn'            => $xn,
            'y0'            => 0,
            'steps'         => $v['steps'],
            'hasil_utama'   => $out['hasil_utama'],
            'turunan_latex' => $out['turunan_latex'],
            'points'        => ['plot' => $relPlot],
        ]);
        if ($req->wantsJson() || $req->is('api/*')) {
            return response()->json(['log' => $log, 'hasil' => $out], 201);
        }
        return back()->with('sukses', 'Hasil: ' . $out['hasil_utama']);
    }

    public function toggleVerify($id)
    {
        $r = RiwayatHitung::findOrFail($id);
        $r->update(['terverifikasi' => !$r->terverifikasi]);
        return back()->with('sukses', 'Status verifikasi diperbarui!');
    }

    public function destroy($id)
    {
        RiwayatHitung::findOrFail($id)->delete();
        return back()->with('sukses', 'Riwayat hitung dihapus!');
    }

    public function plot($file)
    {
        $path = storage_path('app/public/plots/' . basename($file));
        abort_unless(File::exists($path), 404);
        return response()->file($path, ['Access-Control-Allow-Origin' => '*']);
    }

    public function exportCsv()
    {
        $rows = RiwayatHitung::with('user')->latest()->get();
        return response()->streamDownload(function () use ($rows) {
            $f = fopen('php://output', 'w');
            fputcsv($f, ['Peneliti', 'Mode', 'Ekspresi', 'x0', 'xn', 'Steps', 'Hasil']);
            foreach ($rows as $r) {
                fputcsv($f, [
                    $r->user?->name,
                    $r->mode,
                    $r->ekspresi,
                    $r->x0,
                    $r->xn,
                    $r->steps,
                    $r->hasil_utama,
                ]);
            }
            fclose($f);
        }, 'log_lab_virtual.csv');
    }
}
