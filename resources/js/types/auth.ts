export type NotifikasiRingkas = {
    id: string;
    judul: string;
    pesan: string;
    tautan: string | null;
    jenis: string;
    dibaca: boolean;
    waktu: string | null;
    wajib?: boolean;
};

export type User = {
    id: number;
    nama: string;
    name: string;
    email: string;
    peran: 'developer' | 'admin' | 'pimpinan' | 'guru' | 'siswa';
    peran_label: string;
    jabatan: string | null;
    no_whatsapp: string | null;
    url_tanda_tangan: string | null;
    akses_penuh: boolean;
    guru_id: number | null;
    kelas_wali: { id: number; nama: string } | null;
    siswa_id: number | null;
    kelas_siswa: { id: number; nama: string; jabatan: string } | null;
    boleh_input_absensi: boolean;
    notifikasi_belum_dibaca: number;
    notifikasi_terbaru?: NotifikasiRingkas[];
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type SemesterAktif = {
    id: number;
    jenis: 'ganjil' | 'genap';
    tahun_ajaran: string;
    label: string;
    pekan_hari_ini?: 'ganjil' | 'genap' | 'libur';
};

export type Auth = {
    user: User;
};
