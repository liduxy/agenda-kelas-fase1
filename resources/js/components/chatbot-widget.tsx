import { Link, usePage } from '@inertiajs/react';
import {
    Bot,
    ExternalLink,
    Maximize2,
    MessageCircle,
    Minimize2,
    Send,
    Trash2,
    X,
} from 'lucide-react';
import { type FormEvent, useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type Pesan = {
    id: number;
    pengirim: 'pengguna' | 'asisten';
    isi: string;
    created_at?: string;
};

type ModeWidget = 'tertutup' | 'popup' | 'layar_penuh';

function ambilCsrfToken(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

export function ChatbotWidget() {
    const { url } = usePage();
    const [mode, setMode] = useState<ModeWidget>('tertutup');
    const [pesan, setPesan] = useState<Pesan[]>([]);
    const [input, setInput] = useState('');
    const [memuat, setMemuat] = useState(false);
    const [ragTerhubung, setRagTerhubung] = useState(false);
    const akhirRef = useRef<HTMLDivElement | null>(null);

    // Jangan tampilkan widget melayang saat sedang membuka halaman penuh /chatbot
    const diHalamanChatbot = url.startsWith('/chatbot');

    useEffect(() => {
        if (mode !== 'tertutup' && pesan.length === 0) {
            fetch('/chatbot/riwayat', { credentials: 'same-origin' })
                .then((r) => r.json())
                .then((d) => {
                    setPesan(d.pesan ?? []);
                    setRagTerhubung(Boolean(d.rag_terhubung));
                })
                .catch(() => {});
        }
    }, [mode, pesan.length]);

    useEffect(() => {
        akhirRef.current?.scrollIntoView({ behavior: 'smooth' });
    }, [pesan, mode]);

    if (diHalamanChatbot) {
        return null;
    }

    const kirimPesan = async (e: FormEvent) => {
        e.preventDefault();
        const teks = input.trim();
        if (!teks || memuat) return;

        setInput('');
        setMemuat(true);
        const sementaraId = Date.now();
        setPesan((prev) => [...prev, { id: sementaraId, pengirim: 'pengguna', isi: teks }]);

        try {
            const resp = await fetch('/chatbot/kirim', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': ambilCsrfToken(),
                },
                body: JSON.stringify({ isi: teks }),
            });
            const data = await resp.json();
            if (data.pesan_asisten) {
                setPesan((prev) => [
                    ...prev.filter((p) => p.id !== sementaraId),
                    data.pesan_pengguna,
                    data.pesan_asisten,
                ]);
            }
        } catch {
            setPesan((prev) => [
                ...prev,
                { id: Date.now() + 1, pengirim: 'asisten', isi: 'Maaf, gagal menghubungi server.' },
            ]);
        } finally {
            setMemuat(false);
        }
    };

    const bersihkan = async () => {
        await fetch('/chatbot/riwayat', {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: { 'X-XSRF-TOKEN': ambilCsrfToken() },
        });
        setPesan([]);
    };

    if (mode === 'tertutup') {
        return (
            <button
                type="button"
                onClick={() => setMode('popup')}
                title="Buka Asisten Chatbot"
                className="fixed right-5 bottom-5 z-50 flex h-14 w-14 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-lg transition hover:scale-105"
            >
                <MessageCircle className="h-6 w-6" />
            </button>
        );
    }

    const kelasWadah =
        mode === 'layar_penuh'
            ? 'fixed inset-4 z-50 flex flex-col rounded-xl border bg-background shadow-2xl'
            : 'fixed right-5 bottom-5 z-50 flex h-[520px] w-[380px] max-w-[calc(100vw-2rem)] flex-col rounded-xl border bg-background shadow-2xl';

    return (
        <div className={kelasWadah}>
            <div className="flex items-center justify-between border-b px-4 py-3">
                <div className="flex items-center gap-2">
                    <Bot className="h-5 w-5 text-primary" />
                    <div>
                        <p className="text-sm font-semibold">Asisten Agenda SMKN 1 Kawali</p>
                        <p className="text-[11px] text-muted-foreground">
                            {ragTerhubung ? 'Terhubung ke Layanan RAG' : 'Mode Lokal (RAG Siap Dihubungkan)'}
                        </p>
                    </div>
                </div>
                <div className="flex items-center gap-1">
                    <Link
                        href="/chatbot"
                        title="Buka di Halaman Terpisah"
                        className="rounded p-1.5 text-muted-foreground hover:bg-muted"
                    >
                        <ExternalLink className="h-4 w-4" />
                    </Link>
                    <button
                        type="button"
                        onClick={() => setMode(mode === 'popup' ? 'layar_penuh' : 'popup')}
                        title={mode === 'popup' ? 'Perbesar Satu Layar' : 'Perkecil ke Popup'}
                        className="rounded p-1.5 text-muted-foreground hover:bg-muted"
                    >
                        {mode === 'popup' ? (
                            <Maximize2 className="h-4 w-4" />
                        ) : (
                            <Minimize2 className="h-4 w-4" />
                        )}
                    </button>
                    <button
                        type="button"
                        onClick={bersihkan}
                        title="Bersihkan Riwayat"
                        className="rounded p-1.5 text-muted-foreground hover:bg-muted"
                    >
                        <Trash2 className="h-4 w-4" />
                    </button>
                    <button
                        type="button"
                        onClick={() => setMode('tertutup')}
                        title="Perkecil / Tutup"
                        className="rounded p-1.5 text-muted-foreground hover:bg-muted"
                    >
                        <X className="h-4 w-4" />
                    </button>
                </div>
            </div>

            <div className="flex-1 space-y-3 overflow-y-auto p-4 text-sm">
                {pesan.length === 0 && (
                    <div className="rounded-lg bg-muted/60 p-3 text-muted-foreground">
                        Halo! Tanyakan tentang <strong>pekan hari ini</strong>,{' '}
                        <strong>jadwal</strong>, atau <strong>status agenda</strong>. Klik tombol
                        perbesar di atas untuk tampilan satu layar penuh, atau ikon panah untuk
                        halaman khusus chatbot.
                    </div>
                )}
                {pesan.map((item) => (
                    <div
                        key={item.id}
                        className={`flex ${item.pengirim === 'pengguna' ? 'justify-end' : 'justify-start'}`}
                    >
                        <div
                            className={`max-w-[85%] whitespace-pre-wrap rounded-lg px-3 py-2 ${
                                item.pengirim === 'pengguna'
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-muted text-foreground'
                            }`}
                        >
                            {item.isi}
                        </div>
                    </div>
                ))}
                {memuat && (
                    <div className="text-xs text-muted-foreground">Asisten sedang mengetik...</div>
                )}
                <div ref={akhirRef} />
            </div>

            <form onSubmit={kirimPesan} className="flex gap-2 border-t p-3">
                <Input
                    value={input}
                    onChange={(e) => setInput(e.target.value)}
                    placeholder="Ketik pertanyaan atau perintah..."
                    disabled={memuat}
                />
                <Button type="submit" size="icon" disabled={memuat || !input.trim()}>
                    <Send className="h-4 w-4" />
                </Button>
            </form>
        </div>
    );
}
