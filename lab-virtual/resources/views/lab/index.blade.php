<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Admin Lab Virtual Matematika</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script>window.MathJax = { tex: { inlineMath: [['$', '$']] } };</script>
  <script async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark px-3 mb-3">
  <span class="navbar-brand fw-bold">Dashboard Admin Lab Virtual (Dosen & Asisten Lab)</span>
  <a href="{{ route('lab.export') }}" class="btn btn-success btn-sm fw-bold">Unduh Log CSV</a>
</nav>
<div class="container-fluid">
  @if(session('sukses'))
    <div class="alert alert-success py-2 small">{{ session('sukses') }}</div>
  @endif
  <div class="card shadow-sm border-0 mb-3">
    <div class="card-body py-2 small">
      <b>Pantauan Akun Mahasiswa:</b>
      @foreach($users as $u)
        <span class="badge bg-secondary ms-1">{{ $u->name }} ({{ $u->agendas_count }} agenda, {{ $u->riwayat_hitungs_count }} hitung)</span>
      @endforeach
    </div>
  </div>
  <div class="row g-3">
    <div class="col-lg-4">
      <!-- FORM 1: UJI MATH SOLVER PYTHON -->
      <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-primary text-white fw-bold small">Uji Cepat Math Solver (Python)</div>
        <div class="card-body small">
          <form action="{{ route('solver.solve') }}" method="POST">
            @csrf
            <div class="mb-1">
              <label class="me-2"><input type="radio" name="mode" value="eval" checked onchange="aturMode(this.value)"> Evaluasi</label>
              <label class="me-2"><input type="radio" name="mode" value="root" onchange="aturMode(this.value)"> Cari Akar</label>
              <label><input type="radio" name="mode" value="integral" onchange="aturMode(this.value)"> Integral</label>
            </div>
            <select name="method" id="boxMethod" class="form-select form-select-sm mb-1 d-none">
              <option value="riemann">Metode Integral: Riemann Tengah</option>
              <option value="trapesium">Metode Integral: Trapesium</option>
              <option value="simpson" selected>Metode Integral: Simpson 1/3</option>
            </select>
            <input type="text" name="expr" class="form-control form-control-sm mb-1" value="x**3 - 2*x - 5" placeholder="Fungsi f(x)" required>
            <div class="input-group input-group-sm mb-1">
              <input type="number" step="any" name="x0" id="inX0" class="form-control" value="0" placeholder="Batas x0">
              <input type="number" step="any" name="xn" id="inXn" class="form-control" value="5" placeholder="Batas xn">
            </div>
            <label><span id="lblStep">Titik Plot</span> (Slider): <b id="sVal">20</b></label>
            <input type="range" name="steps" min="4" max="60" value="20" class="form-range" oninput="sVal.innerText=this.value">
            <button class="btn btn-primary btn-sm w-100 fw-bold">Hitung di Python</button>
          </form>
          <script>
            function aturMode(m) {
              boxMethod.classList.toggle('d-none', m !== 'integral');
              inXn.classList.toggle('d-none', m === 'root');
              inX0.placeholder = m === 'root' ? 'Tebakan x0' : 'Batas x0';
              lblStep.innerText = m === 'root' ? 'Maks Iterasi' : (m === 'integral' ? 'Jumlah Partisi' : 'Titik Plot');
            }
          </script>
        </div>
      </div>
      <!-- FORM 2: TAMBAH AGENDA LOGBOOK -->
      <div class="card shadow-sm border-0">
        <div class="card-header bg-dark text-white fw-bold small">Tambah Agenda</div>
        <div class="card-body small">
          <form action="{{ route('agenda.store') }}" method="POST">
            @csrf
            <input type="text" name="judul" class="form-control form-control-sm mb-1" placeholder="Judul Riset" required>
            <input type="date" name="tanggal" class="form-control form-control-sm mb-1" required>
            <div class="mb-1">
              <label class="me-2"><input type="radio" name="kategori" value="Komputasi" checked> Komputasi</label>
              <label><input type="radio" name="kategori" value="Bimbingan"> Bimbingan</label>
            </div>
            <label>Prioritas: <b id="pVal">3</b></label>
            <input type="range" name="prioritas" min="1" max="5" value="3" class="form-range" oninput="pVal.innerText=this.value">
            <label class="d-block mb-2"><input type="checkbox" name="selesai" value="1"> Selesai</label>
            <button class="btn btn-dark btn-sm w-100">Simpan Agenda</button>
          </form>
        </div>
      </div>
    </div>
    <div class="col-lg-8">
      <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-dark text-white fw-bold small">
          Pantauan Agenda Mahasiswa (CRUD)
        </div>
        <div class="card-body p-2 table-responsive">
          <table class="table table-sm table-bordered small mb-0">
            <thead class="table-secondary">
              <tr><th>Judul & User</th><th>Tgl</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            @forelse($agendas as $a)
              <tr>
                <td><b>{{ $a->judul }}</b> ({{ $a->user?->name }})</td>
                <td>{{ $a->tanggal }}</td>
                <td>P{{ $a->prioritas }} | {{ $a->selesai ? 'Selesai' : 'Proses' }}</td>
                <td>
                  <form action="{{ route('agenda.update',$a->id) }}" method="POST" class="d-inline">
                    @csrf @method('PUT')
                    <button class="btn btn-warning btn-sm py-0">Toggle</button>
                  </form>
                  <form action="{{ route('agenda.destroy',$a->id) }}" method="POST" class="d-inline">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-sm py-0">Hapus</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="4" class="text-center">Belum ada agenda.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </div>
      <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white fw-bold small">Riwayat Math Solver (MathJax)</div>
        <div class="card-body p-2 table-responsive">
          <table class="table table-sm table-bordered small mb-0">
            <thead class="table-secondary"><tr><th>User (Mode)</th><th>Fungsi & Rumus</th><th>Hasil & Plot</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($riwayats as $r)
              <tr>
                <td>{{ $r->user?->name }} ({{ $r->mode }})</td>
                <td><code>{{ $r->ekspresi }}</code> | ${{ $r->turunan_latex }}$</td>
                <td>
                  <b>{{ $r->hasil_utama }}</b>
                  @if(!empty($r->points['plot']))
                    <br><a href="{{ url('api/plots/' . basename($r->points['plot'])) }}" target="_blank">
                      <img src="{{ url('api/plots/' . basename($r->points['plot'])) }}" style="height:56px" class="rounded border mt-1" alt="Plot">
                    </a>
                  @endif
                </td>
                <td>
                  <form action="{{ route('riwayat.verify',$r->id) }}" method="POST" class="d-inline">@csrf @method('PUT')
                    <button class="btn {{ $r->terverifikasi ? 'btn-success' : 'btn-outline-secondary' }} btn-sm py-0">{{ $r->terverifikasi ? 'OK' : 'Verif' }}</button>
                  </form>
                  <form action="{{ route('riwayat.destroy',$r->id) }}" method="POST" class="d-inline">@csrf @method('DELETE')
                    <button class="btn btn-danger btn-sm py-0">X</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="4" class="text-center">Belum ada riwayat hitung.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
</body></html>
