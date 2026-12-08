<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'kelas_id', 'jadwal_id', 'mata_pelajaran_id', 'guru_id', 'tanggal',
    'jam_ke_mulai', 'jam_ke_selesai', 'status', 'program_diklat',
    'pokok_bahasan', 'jenis_tugas', 'tugas', 'diparaf_pada', 'catatan',
    'catatan_wali_kelas', 'catatan_oleh', 'catatan_pada',
    'diisi_oleh', 'diubah_oleh', 'diubah_pada', 'riwayat_perubahan',
])]
class AgendaKelas extends Model
{
    protected $table = 'agenda_kelas';

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'diparaf_pada' => 'datetime',
            'catatan_pada' => 'datetime',
            'diubah_pada' => 'datetime',
            'riwayat_perubahan' => 'array',
        ];
    }

    /** @return BelongsTo<Kelas, $this> */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    /** @return BelongsTo<Jadwal, $this> */
    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(Jadwal::class);
    }

    /** @return BelongsTo<MataPelajaran, $this> */
    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class);
    }

    /** @return BelongsTo<Guru, $this> */
    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    /** @return BelongsTo<User, $this> */
    public function pengisi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diisi_oleh');
    }

    /** @return BelongsTo<User, $this> */
    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }

    /** @return BelongsTo<User, $this> */
    public function pemberiCatatan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'catatan_oleh');
    }

    public function getJumlahJamAttribute(): int
    {
        return max(1, ($this->jam_ke_selesai - $this->jam_ke_mulai) + 1);
    }

    /**
     * Tambahkan entri baru ke log audit `riwayat_perubahan`.
     *
     * @return list<array{oleh_id: int, oleh_nama: string, peran: string, aksi: string, waktu: string}>
     */
    public function tambahRiwayat(User $aktor, string $aksi): array
    {
        $riwayat = is_array($this->riwayat_perubahan) ? $this->riwayat_perubahan : [];
        $riwayat[] = [
            'oleh_id' => $aktor->id,
            'oleh_nama' => $aktor->nama,
            'peran' => $aktor->peran->value,
            'aksi' => $aksi,
            'waktu' => now()->toDateTimeString(),
        ];

        return $riwayat;
    }
}
