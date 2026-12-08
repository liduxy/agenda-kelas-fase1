import { Head } from '@inertiajs/react';
import { Bot, Send, Trash2 } from 'lucide-react';
import { type FormEvent, useEffect, useRef, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';

type Pesan = {
    id: number;
    pengirim: 'pengguna' | 'asisten';
    isi: string;
    created_at?: string;
};

type Props = {
    pesanAwal: Pesan[];
    ragTerhubung: boolean;
};

function ambilCsrfToken(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

export default function ChatbotPage({ pesanAwal, ragTerhubung }: Props) {
    const [pesan, setPesan] = useState<Pesan[]>(pesanAwal);
    const [input, setInput] = useState('');
    const [memuat, setMemuat] = useState(false);
    const akhirRef = useRef<HTMLDivElement | null>(null);

    useEffect(() => {
        akhirRef.current?.scrollIntoView({ behavior: 'smooth' });
    }, [pesan]);

    const kirim = async (e: FormEvent) => {
        e.preventDefault();
        const teks = input.trim();
        if (!teks || memuat) return;

        setInput('');
        setMemuat(true);
        const tempId = Date.now();
        setPesan((prev) => [...prev, { id: tempId, pengirim: 'pengguna', isi: teks }]);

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
                    ...prev.filter((p) => p.id !== tempId),
                    data.pesan_pengguna,
                    data.pesan_asisten,
                ]);
            }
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

    return (
        <>
            <Head title="Asisten Virtual Chatbot" />

            <div className="flex flex-1 flex-col p-4 md:p-6">
                <Card className="flex flex-1 flex-col min-h-[75vh]">
                    <CardHeader className="flex flex-row items-center justify-between border-b">
                        <div className="flex items-center gap-2.5">
                            <Bot className="h-6 w-6 text-primary" />
                            <div>
                                <CardTitle>Asisten Virtual Buku Agenda — SMKN 1 Kawali</CardTitle>
                                <p className="text-xs text-muted-foreground">
                                    Tampilan halaman penuh terpisah • Siap integrasi Python RAG + LLM API
                                </p>
                            </div>
                        </div>
                        <div className="flex items-center gap-2">
                            <Badge variant={ragTerhubung ? 'default' : 'secondary'}>
                                {ragTerhubung ? 'RAG Aktif' : 'Mode Lokal (Hemat Token)'}
                            </Badge>
                            <Button size="sm" variant="outline" onClick={bersihkan}>
                                <Trash2 className="mr-1 h-3.5 w-3.5" /> Bersihkan
                            </Button>
                        </div>
                    </CardHeader>

                    <CardContent className="flex flex-1 flex-col gap-4 pt-4">
                        <div className="flex-1 space-y-3 overflow-y-auto pr-1 text-sm">
                            {pesan.length === 0 && (
                                <div className="rounded-lg border bg-muted/40 p-4 text-muted-foreground">
                                    Mulai percakapan dengan menanyakan <strong>pekan hari ini</strong>,{' '}
                                    <strong>jadwal</strong>, atau <strong>agenda bulan ini</strong>.
                                </div>
                            )}
                            {pesan.map((item) => (
                                <div
                                    key={item.id}
                                    className={`flex ${item.pengirim === 'pengguna' ? 'justify-end' : 'justify-start'}`}
                                >
                                    <div
                                        className={`max-w-[75%] whitespace-pre-wrap rounded-xl px-4 py-2.5 ${
                                            item.pengirim === 'pengguna'
                                                ? 'bg-primary text-primary-foreground'
                                                : 'bg-muted text-foreground'
                                        }`}
                                    >
                                        {item.isi}
                                    </div>
                                </div>
                            ))}
                            {memuat && <div className="text-xs text-muted-foreground">Menyusun jawaban...</div>}
                            <div ref={akhirRef} />
                        </div>

                        <form onSubmit={kirim} className="flex gap-2 border-t pt-3">
                            <Input
                                value={input}
                                onChange={(e) => setInput(e.target.value)}
                                placeholder="Ketik pertanyaan atau perintah untuk asisten..."
                                disabled={memuat}
                            />
                            <Button type="submit" disabled={memuat || !input.trim()}>
                                <Send className="mr-1.5 h-4 w-4" /> Kirim
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

ChatbotPage.layout = {
    breadcrumbs: [{ title: 'Asisten Chatbot', href: '/chatbot' }],
};
