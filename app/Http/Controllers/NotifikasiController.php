<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotifikasiController extends Controller
{
    public function index(Request $request): Response
    {
        $notifikasi = $request->user()
            ->notifications()
            ->limit(50)
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'judul' => $n->data['judul'] ?? 'Pemberitahuan',
                'pesan' => $n->data['pesan'] ?? '',
                'tautan' => $n->data['tautan'] ?? null,
                'jenis' => $n->data['jenis'] ?? 'info',
                'dibaca' => $n->read_at !== null,
                'waktu' => $n->created_at?->diffForHumans(),
            ]);

        return Inertia::render('notifikasi/index', [
            'notifikasi' => $notifikasi,
        ]);
    }

    public function tandaiDibaca(Request $request, string $id): RedirectResponse
    {
        $notif = $request->user()->notifications()->where('id', $id)->first();
        $notif?->markAsRead();

        return back();
    }

    public function tandaiSemuaDibaca(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Semua pemberitahuan ditandai telah dibaca.']);

        return back();
    }
}
