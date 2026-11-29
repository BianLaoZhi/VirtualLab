import 'dart:convert';
import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter_math_fork/flutter_math.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';

// Chrome PC: 127.0.0.1 | HP Fisik: IP_PC | Emulator: 10.0.2.2
const String kApiBase = 'http://127.0.0.1:8000/api';

void main() => runApp(const LabVirtualApp());

Route<void> _ruteHalus(Widget hal) => PageRouteBuilder(
  transitionDuration: const Duration(milliseconds: 300),
  pageBuilder: (_, _, _) => hal,
  transitionsBuilder: (_, a, _, c) => FadeTransition(opacity: a, child: c),
);

class LabVirtualApp extends StatelessWidget {
  const LabVirtualApp({super.key});
  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      debugShowCheckedModeBanner: false,
      title: 'Lab Virtual Matematika',
      theme: ThemeData(colorSchemeSeed: Colors.indigo, useMaterial3: true),
      home: const LoginPage(),
    );
  }
}

class LoginPage extends StatefulWidget {
  const LoginPage({super.key});
  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  final _namaCtrl = TextEditingController(text: 'Mahasiswa Baru');
  final _emailCtrl = TextEditingController(text: 'mahasiswa@kampus.ac.id');
  final _passCtrl = TextEditingController(text: 'rahasia123');
  bool _daftar = false, _loading = false;
  String _info = '';

  Future<void> _submitAuth() async {
    setState(() {
      _loading = true;
      _info = '';
    });
    final ep = _daftar ? 'register' : 'login';
    try {
      final r = await http.post(
        Uri.parse('$kApiBase/$ep'),
        headers: {'Accept': 'application/json'},
        body: {
          'name': _namaCtrl.text,
          'email': _emailCtrl.text,
          'password': _passCtrl.text,
        },
      );
      if ((r.statusCode == 200 || r.statusCode == 201) && mounted) {
        final d = jsonDecode(r.body);
        Navigator.pushReplacement(
          context,
          _ruteHalus(LabHomePage(token: d['token'], nama: d['user']['name'])),
        );
      } else {
        setState(() => _info = 'Autentikasi gagal (${r.statusCode})!');
      }
    } catch (e) {
      setState(() => _info = 'Gagal terhubung ke server.');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Login Lab Virtual Matematika')),
      body: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            if (_daftar)
              TextField(
                controller: _namaCtrl,
                decoration: const InputDecoration(labelText: 'Nama Lengkap'),
              ),
            TextField(
              controller: _emailCtrl,
              decoration: const InputDecoration(labelText: 'Email'),
            ),
            const SizedBox(height: 8),
            TextField(
              controller: _passCtrl,
              obscureText: true,
              decoration: const InputDecoration(labelText: 'Password'),
            ),
            const SizedBox(height: 14),
            SizedBox(
              width: double.infinity,
              child: FilledButton(
                onPressed: _loading ? null : _submitAuth,
                child: _loading
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : Text(
                        _daftar
                            ? 'Daftar Akun & Masuk'
                            : 'Masuk ke Lab Virtual',
                      ),
              ),
            ),
            TextButton(
              onPressed: () => setState(() => _daftar = !_daftar),
              child: Text(
                _daftar
                    ? 'Sudah punya akun? Login'
                    : 'Belum punya akun? Daftar Baru',
              ),
            ),
            if (_info.isNotEmpty)
              Text(_info, style: const TextStyle(color: Colors.red)),
          ],
        ),
      ),
    );
  }
}

class LabHomePage extends StatefulWidget {
  final String token, nama;
  const LabHomePage({super.key, required this.token, required this.nama});
  @override
  State<LabHomePage> createState() => _LabHomePageState();
}

class _LabHomePageState extends State<LabHomePage> {
  int _tab = 0;
  bool _modeDasar = false, _loading = false;
  // State Mode 1: Kalkulator Dasar (lokal Dart)
  String _layar = '0', _op = '';
  double? _op1;
  bool _reset = false;
  // State Mode 2: Math Solver 1 Variabel f(x) (Python + Matplotlib + LaTeX)
  String _mode = 'integral', _intMethod = 'simpson';
  final _exprCtrl = TextEditingController(text: 'x**2 + sin(x)');
  final _x0Ctrl = TextEditingController(text: '0');
  final _xnCtrl = TextEditingController(text: '3');
  double _steps = 20;
  String _hasilUtama = 'Tekan Hitung untuk menjalankan Math Solver';
  String _latex = '';
  String _plotUrl = '';
  // State Tab 2: Agenda Logbook
  final _judulCtrl = TextEditingController();
  final _tglCtrl = TextEditingController(text: '2026-11-30');
  String _kat = 'Komputasi';
  double _prio = 3;
  bool _selesai = false;
  List<dynamic> _agendas = [];

  Map<String, String> get _hdr => {
    'Accept': 'application/json',
    'Authorization': 'Bearer ${widget.token}',
  };
  void _pesan(String t) {
    if (mounted)
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t)));
  }

  @override
  void initState() {
    super.initState();
    _loadAgendas();
  }

  Future<void> _hitungPython() async {
    setState(() => _loading = true);
    try {
      final r = await http.post(
        Uri.parse('$kApiBase/solve'),
        headers: _hdr,
        body: {
          'mode': _mode,
          'method': _intMethod,
          'expr': _exprCtrl.text,
          'x0': _x0Ctrl.text,
          'xn': _xnCtrl.text,
          'steps': '${_steps.round()}',
        },
      );
      if (r.statusCode == 201 && mounted) {
        final h = jsonDecode(r.body)['hasil'];
        setState(() {
          _hasilUtama = '${h['hasil_utama']}\n${h['ringkasan']}';
          _latex = h['turunan_latex'] ?? '';
          _plotUrl = h['plot_url'] ?? '';
        });
      } else {
        _pesan('Error (${r.statusCode}): periksa format f(x)!');
      }
    } catch (e) {
      _pesan('Gagal terhubung ke server!');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _loadAgendas() async {
    final r = await http.get(Uri.parse('$kApiBase/agendas'), headers: _hdr);
    if (r.statusCode == 200 && mounted) {
      setState(() => _agendas = jsonDecode(r.body)['agendas'] ?? []);
    }
  }

  Future<void> _simpanAgenda() async {
    if (_judulCtrl.text.isEmpty) {
      _pesan('Isi judul agenda dulu!');
      return;
    }
    await http.post(
      Uri.parse('$kApiBase/agendas'),
      headers: _hdr,
      body: {
        'judul': _judulCtrl.text,
        'tanggal': _tglCtrl.text,
        'kategori': _kat,
        'prioritas': '${_prio.round()}',
        'selesai': _selesai ? '1' : '0',
      },
    );
    _judulCtrl.clear();
    await _loadAgendas();
    _pesan('Agenda tersimpan!');
  }

  Future<void> _toggleAgenda(int id, bool s) async {
    await http.put(
      Uri.parse('$kApiBase/agendas/$id'),
      headers: {..._hdr, 'Content-Type': 'application/json'},
      body: jsonEncode({'selesai': s}),
    );
    await _loadAgendas();
  }

  Future<void> _hapusAgenda(int id) async {
    await http.delete(Uri.parse('$kApiBase/agendas/$id'), headers: _hdr);
    await _loadAgendas();
    _pesan('Agenda dihapus!');
  }

  Future<void> _logout() async {
    try {
      await http.post(Uri.parse('$kApiBase/logout'), headers: _hdr);
    } catch (_) {}
    if (mounted)
      Navigator.pushReplacement(context, _ruteHalus(const LoginPage()));
  }

  String _fmt(double v) => v == v.roundToDouble()
      ? '${v.toInt()}'
      : v.toStringAsFixed(6).replaceFirst(RegExp(r'\.?0+$'), '');

  void _tekanTombol(String k) {
    setState(() {
      if (k == 'C') {
        _layar = '0';
        _op = '';
        _op1 = null;
        _reset = false;
        return;
      }
      if (k == 'DEL') {
        _layar = _layar.length > 1
            ? _layar.substring(0, _layar.length - 1)
            : '0';
        return;
      }
      final cur = double.tryParse(_layar) ?? 0;
      if (k == 'sqrt') {
        _layar = cur < 0 ? 'Error' : _fmt(math.sqrt(cur));
        _reset = true;
        return;
      }
      if (k == '%') {
        _layar = _fmt(cur / 100);
        _reset = true;
        return;
      }
      if (['+', '-', '*', '/', '^'].contains(k)) {
        _op1 = cur;
        _op = k;
        _reset = true;
        return;
      }
      if (k == '=' && _op1 != null && _op.isNotEmpty) {
        final double? r = switch (_op) {
          '+' => _op1! + cur,
          '-' => _op1! - cur,
          '*' => _op1! * cur,
          '/' => cur == 0 ? null : _op1! / cur,
          '^' => math.pow(_op1!, cur).toDouble(),
          _ => cur,
        };
        _layar = (r == null || r.isNaN || r.isInfinite) ? 'Error' : _fmt(r);
        _op = '';
        _op1 = null;
        _reset = true;
        return;
      }
      if (k == '.' && _layar.contains('.') && !_reset) return;
      _layar = (_layar == '0' || _layar == 'Error' || _reset)
          ? (k == '.' ? '0.' : k)
          : '$_layar$k';
      _reset = false;
    });
  }

  Widget _panelDasar() {
    const baris = [
      ['C', 'DEL', '%', 'sqrt'],
      ['7', '8', '9', '/'],
      ['4', '5', '6', '*'],
      ['1', '2', '3', '-'],
      ['0', '.', '^', '+'],
    ];
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          children: [
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: Colors.indigo.shade50,
                borderRadius: BorderRadius.circular(8),
              ),
              child: Text(
                _op.isEmpty
                    ? _layar
                    : '${_fmt(_op1!)} $_op ${_reset ? '' : _layar}',
                textAlign: TextAlign.right,
                style: const TextStyle(
                  fontSize: 26,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ),
            const SizedBox(height: 8),
            ...baris.map(
              (r) => Padding(
                padding: const EdgeInsets.only(bottom: 6),
                child: Row(
                  children: r
                      .map(
                        (k) => Expanded(
                          child: Padding(
                            padding: const EdgeInsets.symmetric(horizontal: 3),
                            child: OutlinedButton(
                              onPressed: () => _tekanTombol(k),
                              child: Text(k),
                            ),
                          ),
                        ),
                      )
                      .toList(),
                ),
              ),
            ),
            SizedBox(
              width: double.infinity,
              child: FilledButton(
                onPressed: () => _tekanTombol('='),
                child: const Text('=', style: TextStyle(fontSize: 20)),
              ),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('Lab Virtual - ${widget.nama}'),
        actions: [
          IconButton(
            icon: const Icon(Icons.download),
            onPressed: () => launchUrl(
              Uri.parse('$kApiBase/export-csv'),
              mode: LaunchMode.externalApplication,
            ),
          ),
          IconButton(icon: const Icon(Icons.logout), onPressed: _logout),
        ],
      ),
      body: _tab == 0 ? _tabKalkulator() : _tabAgenda(),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab,
        onDestinationSelected: (i) => setState(() => _tab = i),
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.calculate),
            label: 'Math Solver',
          ),
          NavigationDestination(icon: Icon(Icons.event_note), label: 'Agenda'),
        ],
      ),
    );
  }

  Widget _tabKalkulator() => ListView(
    padding: const EdgeInsets.all(12),
    children: [
      SegmentedButton<bool>(
        segments: const [
          ButtonSegment(
            value: true,
            label: Text('Dasar'),
            icon: Icon(Icons.dialpad),
          ),
          ButtonSegment(
            value: false,
            label: Text('Solver f(x)'),
            icon: Icon(Icons.functions),
          ),
        ],
        selected: {_modeDasar},
        onSelectionChanged: (s) => setState(() => _modeDasar = s.first),
      ),
      const SizedBox(height: 8),
      if (_modeDasar)
        _panelDasar()
      else ...[
        if (_loading)
          const Padding(
            padding: EdgeInsets.only(bottom: 8),
            child: LinearProgressIndicator(),
          ),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(10),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Wrap(
                  spacing: 8,
                  children: ['eval', 'root', 'integral']
                      .map(
                        (m) => ChoiceChip(
                          label: Text(m.toUpperCase()),
                          selected: _mode == m,
                          onSelected: (_) => setState(() => _mode = m),
                        ),
                      )
                      .toList(),
                ),
                if (_mode == 'integral')
                  DropdownButtonFormField<String>(
                    value: _intMethod,
                    decoration: const InputDecoration(
                      labelText: 'Metode Integral',
                    ),
                    items: const [
                      DropdownMenuItem(
                        value: 'riemann',
                        child: Text('Riemann Tengah'),
                      ),
                      DropdownMenuItem(
                        value: 'trapesium',
                        child: Text('Trapesium'),
                      ),
                      DropdownMenuItem(
                        value: 'simpson',
                        child: Text('Simpson 1/3'),
                      ),
                    ],
                    onChanged: (v) => setState(() => _intMethod = v!),
                  ),
                TextField(
                  controller: _exprCtrl,
                  decoration: const InputDecoration(labelText: 'Fungsi f(x)'),
                ),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: _x0Ctrl,
                        decoration: InputDecoration(
                          labelText: _mode == 'root'
                              ? 'Tebakan x0'
                              : 'Batas x0',
                        ),
                      ),
                    ),
                    if (_mode != 'root') ...[
                      const SizedBox(width: 6),
                      Expanded(
                        child: TextField(
                          controller: _xnCtrl,
                          decoration: const InputDecoration(
                            labelText: 'Batas xn',
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
                Text(
                  '${_mode == 'root' ? 'Maks Iterasi' : (_mode == 'integral' ? 'Jumlah Partisi' : 'Titik Plot')}: ${_steps.round()}',
                ),
                Slider(
                  value: _steps,
                  min: 4,
                  max: 60,
                  divisions: 14,
                  onChanged: (v) => setState(() => _steps = v),
                ),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton.icon(
                    onPressed: _loading ? null : _hitungPython,
                    icon: const Icon(Icons.play_arrow),
                    label: Text(
                      _loading ? 'Menghitung...' : 'Hitung & Render Plot',
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 8),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(12),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _hasilUtama,
                  style: const TextStyle(fontWeight: FontWeight.bold),
                ),
                if (_latex.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.symmetric(vertical: 8),
                    child: SingleChildScrollView(
                      scrollDirection: Axis.horizontal,
                      child: Math.tex(
                        _latex,
                        textStyle: const TextStyle(
                          fontSize: 16,
                          color: Colors.indigo,
                        ),
                      ),
                    ),
                  ),
                if (_plotUrl.isNotEmpty)
                  ClipRRect(
                    borderRadius: BorderRadius.circular(8),
                    child: Image.network(
                      _plotUrl,
                      width: double.infinity,
                      fit: BoxFit.contain,
                      errorBuilder: (_, _, _) => const Text(
                        'Gagal memuat gambar plot dari server.',
                        style: TextStyle(color: Colors.red),
                      ),
                    ),
                  )
                else
                  Container(
                    height: 120,
                    width: double.infinity,
                    alignment: Alignment.center,
                    decoration: BoxDecoration(
                      color: Colors.indigo.shade50,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: const Text(
                      'Grafik Matplotlib akan tampil di sini',
                      style: TextStyle(color: Colors.black54),
                    ),
                  ),
              ],
            ),
          ),
        ),
      ],
    ],
  );

  Future<void> _pilihTanggal() async {
    final d = await showDatePicker(
      context: context,
      initialDate: DateTime.now(),
      firstDate: DateTime(2024),
      lastDate: DateTime(2030),
    );
    if (d != null) {
      setState(
        () => _tglCtrl.text =
            '${d.year}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}',
      );
    }
  }

  Widget _tabAgenda() => ListView(
    padding: const EdgeInsets.all(12),
    children: [
      Card(
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Tambah Agenda / Logbook Riset',
                style: TextStyle(fontWeight: FontWeight.bold),
              ),
              TextField(
                controller: _judulCtrl,
                decoration: const InputDecoration(labelText: 'Judul Agenda'),
              ),
              TextField(
                controller: _tglCtrl,
                readOnly: true,
                onTap: _pilihTanggal,
                decoration: const InputDecoration(
                  labelText: 'Tanggal (DatePicker)',
                  suffixIcon: Icon(Icons.calendar_today),
                ),
              ),
              const SizedBox(height: 6),
              Wrap(
                spacing: 8,
                children: ['Komputasi', 'Bimbingan', 'Seminar']
                    .map(
                      (k) => ChoiceChip(
                        label: Text(k),
                        selected: _kat == k,
                        onSelected: (_) => setState(() => _kat = k),
                      ),
                    )
                    .toList(),
              ),
              Text('Prioritas (Slider): Level ${_prio.round()}'),
              Slider(
                value: _prio,
                min: 1,
                max: 5,
                divisions: 4,
                onChanged: (v) => setState(() => _prio = v),
              ),
              CheckboxListTile(
                title: const Text('Tandai Selesai'),
                value: _selesai,
                onChanged: (v) => setState(() => _selesai = v!),
              ),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: _simpanAgenda,
                  child: const Text('Simpan Agenda ke Database'),
                ),
              ),
            ],
          ),
        ),
      ),
      const SizedBox(height: 8),
      ..._agendas.map(
        (a) => Card(
          child: ListTile(
            title: Text('${a['judul']} (${a['kategori']})'),
            subtitle: Text(
              'Tanggal: ${a['tanggal']} | Prioritas: ${a['prioritas']}',
            ),
            leading: Checkbox(
              value: a['selesai'] == true,
              onChanged: (v) => _toggleAgenda(a['id'], v ?? false),
            ),
            trailing: IconButton(
              icon: const Icon(Icons.delete, color: Colors.red),
              onPressed: () => _hapusAgenda(a['id']),
            ),
          ),
        ),
      ),
    ],
  );
}
