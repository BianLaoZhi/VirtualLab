<?php

namespace App\Http\Controllers;

use App\Models\{Agenda, RiwayatHitung, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AgendaController extends Controller
{
    private function isApi(Request $r): bool
    {
        return $r->wantsJson() || $r->is('api/*');
    }

    public function index(Request $req)
    {
        $agendas  = Agenda::with('user')->latest()->get();
        $riwayats = RiwayatHitung::with('user')->latest()->get();
        $users    = User::withCount(['agendas', 'riwayatHitungs'])->get();
        if ($this->isApi($req)) {
            return response()->json(compact('agendas', 'riwayats'));
        }
        return view('lab.index', compact('agendas', 'riwayats', 'users'));
    }

    public function store(Request $req)
    {
        $v = $req->validate([
            'judul'     => 'required|max:150',
            'tanggal'   => 'required|date',
            'kategori'  => 'required',
            'prioritas' => 'required|integer|min:1|max:5',
        ]);
        $u = $req->user() ?? User::firstOrCreate(
            ['email' => 'mahasiswa@kampus.ac.id'],
            ['name' => 'Mahasiswa Riset', 'password' => Hash::make('rahasia123')]
        );
        $a = Agenda::create($v + [
            'user_id' => $u->id,
            'catatan' => $req->catatan,
            'selesai' => $req->boolean('selesai'),
        ]);
        return $this->isApi($req)
            ? response()->json($a->load('user'), 201)
            : back()->with('sukses', 'Agenda tersimpan!');
    }

    public function update(Request $req, $id)
    {
        $a = Agenda::findOrFail($id);
        $a->update([
            'prioritas' => (int) $req->input('prioritas', $a->prioritas),
            'selesai'   => $req->boolean('selesai', !$a->selesai),
        ]);
        return $this->isApi($req)
            ? response()->json($a)
            : back()->with('sukses', 'Updated!');
    }

    public function destroy(Request $req, $id)
    {
        Agenda::findOrFail($id)->delete();
        return $this->isApi($req)
            ? response()->json(['deleted' => true])
            : back()->with('sukses', 'Dihapus!');
    }
}
