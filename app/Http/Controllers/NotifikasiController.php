<?php

namespace App\Http\Controllers;

use App\Services\PemberitahuanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotifikasiController extends Controller
{
    public function __construct(private readonly PemberitahuanService $pemberitahuan) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $tanggungan = $this->pemberitahuan->tanggunganBelumMengisi($user);

        $riwayat = $user->notifications()
            ->limit(50)
            ->get()
            ->map(fn ($n) => [
                'id' => (string) $n->id,
                'judul' => $n->data['judul'] ?? 'Pemberitahuan',
                'pesan' => $n->data['pesan'] ?? '',
                'tautan' => $n->data['tautan'] ?? null,
                'jenis' => $n->data['jenis'] ?? 'info',
                'dibaca' => $n->read_at !== null,
                'waktu' => $n->created_at?->diffForHumans(),
                'wajib' => false,
            ]);

        return Inertia::render('notifikasi/index', [
            'tanggungan' => $tanggungan,
            'notifikasi' => $riwayat,
        ]);
    }

    public function tandaiDibaca(Request $request, string $id): RedirectResponse
    {
        $notif = $request->user()->notifications()->where('id', $id)->first();
        $notif?->markAsRead();

        $tautan = $notif?->data['tautan'] ?? null;
        if ($request->boolean('buka') && is_string($tautan) && str_starts_with($tautan, '/')) {
            return redirect($tautan);
        }

        return back();
    }

    public function tandaiSemuaDibaca(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Semua pesan riwayat ditandai telah dibaca.']);

        return back();
    }
}
