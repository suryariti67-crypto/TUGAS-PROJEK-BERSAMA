<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class TransaksiController extends Controller
{
    public function index()
    {
        // INPUT: Mengambil ID user yang sedang login dari session aktif
        $userId = Auth::id();

        $transaksis = Transaksi::where('user_id', $userId)
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // Hitung total dari data transaksi milik user yang sedang login
        $totalPemasukan = $transaksis->where('jenis', 'pemasukan')->sum('nominal');
        $totalPengeluaran = $transaksis->where('jenis', 'pengeluaran')->sum('nominal');
        $saldo = $totalPemasukan - $totalPengeluaran;

        // OUTPUT: Menampilkan halaman utama keuangan beserta data transaksi dan rekap saldo user
        return view('keuangan.index', compact(
            'transaksis',
            'totalPemasukan',
            'totalPengeluaran',
            'saldo'
        ));
    }

    public function store(Request $request)
    {
        // INPUT: Mengambil dan memvalidasi data transaksi baru dari form
        $data = $request->validate([
            'tanggal' => 'required|date',
            'jenis' => 'required|in:pemasukan,pengeluaran',
            'kategori' => 'required|string|max:50',
            'nominal' => 'required|numeric|min:0.01',
            'keterangan' => 'nullable|string',
        ]);

        // Pasang user_id sesuai akun yang login agar transaksi tidak tercampur dengan user lain
        $data['user_id'] = Auth::id();

        Transaksi::create($data);

        // OUTPUT: Kembali ke halaman utama dengan pesan sukses tambah transaksi
        return redirect('/')->with('success', 'Transaksi berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        // INPUT: Mengambil ID transaksi di URL ($id) dan data baru yang divalidasi dari form edit
        $data = $request->validate([
            'tanggal' => 'required|date',
            'jenis' => 'required|in:pemasukan,pengeluaran',
            'kategori' => 'required|string|max:50',
            'nominal' => 'required|numeric|min:0.01',
            'keterangan' => 'nullable|string',
        ]);

        // Filter user_id supaya user hanya bisa mengubah transaksi miliknya sendiri
        $transaksi = Transaksi::where('user_id', Auth::id())->findOrFail($id);
        $transaksi->update($data);

        // OUTPUT: Kembali ke halaman utama dengan pesan sukses update transaksi
        return redirect('/')->with('success', 'Transaksi berhasil diperbarui.');
    }

    public function destroy($id)
    {
        // INPUT: Mengambil ID transaksi yang akan dihapus dari URL ($id) dan user aktif
        $transaksi = Transaksi::where('user_id', Auth::id())->findOrFail($id);
        $transaksi->delete();

        // OUTPUT: Kembali ke halaman utama dengan pesan sukses hapus transaksi
        return redirect('/')->with('success', 'Transaksi berhasil dihapus.');
    }

    public function analisisGemini(Request $request)
    {
        // INPUT: Memicu analisis dari tombol/form request dan mengambil transaksi milik user aktif
        $apiKey = config('services.gemini.key');
        $model = config('services.gemini.model', 'gemini-2.5-flash');

        if (empty($apiKey)) {
            // OUTPUT: Kembali ke halaman sebelumnya dengan pesan error jika API key kosong
            return back()->with('error_gemini', 'GEMINI_API_KEY belum diatur di file .env.');
        }

        $transaksis = $this->ambilTransaksiUser();

        if ($transaksis->isEmpty()) {
            // OUTPUT: Kembali ke halaman sebelumnya jika user belum punya transaksi
            return back()->with('error_gemini', 'Belum ada data transaksi untuk dianalisis.');
        }

        $prompt = "Kamu adalah asisten analisis keuangan pribadi yang ringkas, jelas, dan membantu.\n"
            . "Analisis daftar transaksi berikut dalam Bahasa Indonesia:\n"
            . "1. Ringkasan total pemasukan, pengeluaran, dan selisih/saldo bersih.\n"
            . "2. Kategori atau pos pengeluaran terbesar.\n"
            . "3. Evaluasi pola belanja dan 2-3 saran praktis yang realistis.\n\n"
            . "Data transaksi:\n" . $this->susunDaftarTransaksi($transaksis);

        try {
            $hasilAnalisis = $this->kirimKeGemini($apiKey, $model, $prompt);

            // OUTPUT: Kembali ke halaman sebelumnya membawa hasil analisis dari Gemini
            return back()->with('hasil_gemini', $hasilAnalisis);
        } catch (\Throwable $e) {
            // OUTPUT: Kembali ke halaman sebelumnya dengan pesan error koneksi/API
            return back()->with('error_gemini', 'Terjadi kesalahan koneksi: ' . $e->getMessage());
        }
    }

    public function chatGemini(Request $request)
    {
        // INPUT: Mengambil dan memvalidasi pesan user saat ini serta riwayat chat (history)
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'history' => ['nullable', 'array', 'max:20'],
            'history.*.role' => ['required_with:history', 'in:user,model'],
            'history.*.text' => ['required_with:history', 'string', 'max:4000'],
        ]);

        $apiKey = config('services.gemini.key');
        $model = config('services.gemini.model', 'gemini-2.5-flash');

        if (empty($apiKey)) {
            // OUTPUT: Mengembalikan respons JSON error 500 jika API key belum dikonfigurasi
            return response()->json([
                'error' => 'GEMINI_API_KEY belum diatur di file .env.',
            ], 500);
        }

        // Ambil data transaksi khusus user yang sedang login sebagai konteks chat
        $transaksis = $this->ambilTransaksiUser();

        $totalPemasukan = $transaksis->where('jenis', 'pemasukan')->sum('nominal');
        $totalPengeluaran = $transaksis->where('jenis', 'pengeluaran')->sum('nominal');
        $saldo = $totalPemasukan - $totalPengeluaran;

        $daftarTransaksi = $transaksis->isEmpty()
            ? 'Belum ada data transaksi tercatat.'
            : $this->susunDaftarTransaksi($transaksis);

        $systemInstruction = "Kamu adalah asisten chat keuangan pribadi dan edukator keuangan umum di aplikasi Catatan Keuangan. "
            . "Jawablah dalam Bahasa Indonesia yang ramah, jelas, ringkas, dan akurat.\n"
            . "- Jika pertanyaan menyangkut data atau kondisi keuangan pengguna, gunakan ringkasan dan daftar transaksi di bawah.\n"
            . "- Kamu juga boleh menjawab pertanyaan umum seputar keuangan (seperti budgeting, tabungan, dana darurat, investasi dasar, cicilan, dan istilah keuangan), selama masih berhubungan dengan keuangan.\n"
            . "- Jika pertanyaan berada di luar topik keuangan, arahkan pengguna dengan sopan agar bertanya seputar keuangan atau transaksi mereka.\n\n"
            . "Ringkasan saldo saat ini:\n"
            . "- Total Pemasukan: Rp" . number_format((float) $totalPemasukan, 0, ',', '.') . "\n"
            . "- Total Pengeluaran: Rp" . number_format((float) $totalPengeluaran, 0, ',', '.') . "\n"
            . "- Saldo Bersih: Rp" . number_format((float) $saldo, 0, ',', '.') . "\n\n"
            . "Daftar transaksi:\n{$daftarTransaksi}";

        $contents = [];

        foreach ($validated['history'] ?? [] as $item) {
            $contents[] = [
                'role' => $item['role'],
                'parts' => [
                    ['text' => $item['text']],
                ],
            ];
        }

        $contents[] = [
            'role' => 'user',
            'parts' => [
                ['text' => $validated['message']],
            ],
        ];

        try {
            $balasan = $this->kirimKeGemini($apiKey, $model, $contents, $systemInstruction);

            // OUTPUT: Mengembalikan balasan chat Gemini dalam format JSON untuk frontend
            return response()->json([
                'reply' => $balasan,
            ]);
        } catch (\Throwable $e) {
            // OUTPUT: Mengembalikan pesan error koneksi dalam format JSON
            return response()->json([
                'error' => 'Terjadi kesalahan koneksi: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function ambilTransaksiUser()
    {
        return Transaksi::where('user_id', Auth::id())
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();
    }

    private function susunDaftarTransaksi($transaksis): string
    {
        return $transaksis->map(function ($item) {
            $tanggal = $item->tanggal ?? $item->created_at?->format('Y-m-d');
            $jenis = $item->jenis ?? '-';
            $kategori = $item->kategori ?? '-';
            $nominal = number_format((float) ($item->nominal ?? 0), 0, ',', '.');
            $keterangan = $item->keterangan ?? '-';

            return "- Tanggal: {$tanggal} | Jenis: {$jenis} | Kategori: {$kategori} | Nominal: Rp{$nominal} | Keterangan: {$keterangan}";
        })->implode("\n");
    }

    private function kirimKeGemini(string $apiKey, string $model, string|array $input, ?string $systemInstruction = null): string
    {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $contents = is_string($input)
            ? [['parts' => [['text' => $input]]]]
            : $input;

        $payload = ['contents' => $contents];

        if ($systemInstruction !== null) {
            $payload['system_instruction'] = [
                'parts' => [['text' => $systemInstruction]],
            ];
        }

        $response = Http::timeout(30)
            ->withHeaders([
                'x-goog-api-key' => $apiKey,
                'Content-Type' => 'application/json',
            ])
            ->post($url, $payload);

        if ($response->failed()) {
            $pesanError = $response->json('error.message') ?? 'Gagal menghubungi Gemini API.';
            throw new \RuntimeException('Error Gemini: ' . $pesanError);
        }

        return $response->json('candidates.0.content.parts.0.text')
            ?? 'Tidak ada balasan teks dari Gemini.';
    }
}