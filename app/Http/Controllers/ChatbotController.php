<?php

namespace App\Http\Controllers;

use App\Models\AgendaKelas;
use App\Models\Jadwal;
use App\Models\PercakapanChat;
use App\Models\PesanChat;
use App\Models\Semester;
use App\Services\KalenderPekanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use Inertia\Response;

class ChatbotController extends Controller
{
    public function __construct(private readonly KalenderPekanService $kalender) {}

    /** Halaman chatbot layar penuh terpisah (/chatbot). */
    public function index(Request $request): Response
    {
        $percakapan = $this->percakapanAktif($request->user()->id);

        return Inertia::render('chatbot/index', [
            'percakapanId' => $percakapan->id,
            'pesanAwal' => $percakapan->pesan()->get(['id', 'pengirim', 'isi', 'created_at']),
            'ragTerhubung' => filled(config('services.chatbot_rag.url')),
        ]);
    }

    /** Ambil riwayat pesan (JSON untuk widget melayang). */
    public function riwayat(Request $request): JsonResponse
    {
        $percakapan = $this->percakapanAktif($request->user()->id);

        return response()->json([
            'percakapan_id' => $percakapan->id,
            'rag_terhubung' => filled(config('services.chatbot_rag.url')),
            'pesan' => $percakapan->pesan()->get(['id', 'pengirim', 'isi', 'created_at']),
        ]);
    }

    /** Kirim pesan ke asisten: diteruskan ke layanan Python RAG jika dikonfigurasi, atau dijawab oleh fallback lokal. */
    public function kirim(Request $request): JsonResponse
    {
        $data = $request->validate([
            'isi' => ['required', 'string', 'max:2000'],
        ]);

        $user = $request->user();
        $percakapan = $this->percakapanAktif($user->id);

        $pesanPengguna = PesanChat::create([
            'percakapan_chat_id' => $percakapan->id,
            'pengirim' => 'pengguna',
            'isi' => $data['isi'],
        ]);

        $ragUrl = config('services.chatbot_rag.url');
        $ragKey = config('services.chatbot_rag.key');
        $balasan = '';
        $token = 0;

        if ($ragUrl) {
            try {
                $resp = Http::timeout(25)
                    ->withHeaders($ragKey ? ['X-API-Key' => $ragKey] : [])
                    ->post(rtrim($ragUrl, '/').'/chat', [
                        'pengguna_id' => $user->id,
                        'nama' => $user->nama,
                        'peran' => $user->peran->value,
                        'guru_id' => $user->guru?->id,
                        'percakapan_id' => $percakapan->id,
                        'pesan' => $data['isi'],
                    ]);

                if ($resp->successful()) {
                    $balasan = (string) $resp->json('jawaban', '');
                    $token = (int) $resp->json('jumlah_token', 0);
                }
            } catch (\Throwable) {
                // Jatuh ke fallback lokal di bawah
            }
        }

        if ($balasan === '') {
            $balasan = $this->jawabanLokal($data['isi'], $user->id);
        }

        $pesanAsisten = PesanChat::create([
            'percakapan_chat_id' => $percakapan->id,
            'pengirim' => 'asisten',
            'isi' => $balasan,
            'jumlah_token' => $token,
        ]);

        return response()->json([
            'pesan_pengguna' => $pesanPengguna,
            'pesan_asisten' => $pesanAsisten,
        ]);
    }

    public function bersihkan(Request $request): JsonResponse
    {
        $percakapan = $this->percakapanAktif($request->user()->id);
        $percakapan->pesan()->delete();

        return response()->json(['ok' => true]);
    }

    private function percakapanAktif(int $penggunaId): PercakapanChat
    {
        return PercakapanChat::firstOrCreate(
            ['pengguna_id' => $penggunaId],
            ['judul' => 'Asisten Agenda SMKN 1 Kawali'],
        );
    }

    /**
     * Respons hemat token (tanpa memanggil LLM) untuk pertanyaan umum
     * sekaligus fallback ketika layanan Python RAG belum dijalankan.
     */
    private function jawabanLokal(string $pertanyaan, int $penggunaId): string
    {
        $q = strtolower($pertanyaan);
        $semester = Semester::aktif();
        $statusHariIni = $this->kalender->statusTanggal(now(), $semester);

        if (str_contains($q, 'pekan') || str_contains($q, 'minggu')) {
            return 'Hari ini ('.now()->translatedFormat('l, d F Y').') termasuk **Pekan '.strtoupper($statusHariIni['pekan']).'**'
                .($statusHariIni['keterangan'] ? " ({$statusHariIni['keterangan']})." : '.');
        }

        if (str_contains($q, 'jadwal')) {
            $jumlah = $semester ? Jadwal::where('semester_id', $semester->id)->where('pekan', $statusHariIni['pekan'])->count() : 0;

            return "Saat ini tercatat {$jumlah} slot jadwal untuk pekan {$statusHariIni['pekan']}. Anda dapat membuka menu **Jadwal Kelas** atau **Jadwal Guru** di sidebar untuk rinciannya.";
        }

        if (str_contains($q, 'agenda')) {
            $totalBulan = AgendaKelas::whereMonth('tanggal', now()->month)->whereYear('tanggal', now()->year)->count();

            return "Total agenda kelas yang sudah terisi bulan ini: **{$totalBulan} entri**. Untuk mengisi atau melengkapi agenda, silakan buka menu **Agenda Kelas**.\n\n(Mode layanan Python RAG belum terhubung — atur `CHATBOT_RAG_URL` di `.env` saat layanan Python siap agar asisten dapat menjawab dengan RAG & mengisi agenda multi-kelas otomatis.)";
        }

        return "Halo! Saya Asisten Virtual Buku Agenda SMKN 1 Kawali. Saat ini berjalan dalam **mode lokal (hemat token)** karena layanan Python RAG (`CHATBOT_RAG_URL`) belum aktif.\n\nCoba tanyakan tentang:\n- **Pekan hari ini** (ganjil/genap)\n- **Ringkasan jadwal**\n- **Status agenda bulan ini**\n\nNantinya, setelah API LLM + Python RAG dihubungkan, saya dapat membantu tanya-jawab dokumen sekolah dan pengisian agenda beberapa kelas sekaligus dengan konfirmasi.";
    }
}
