<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tahun_ajaran_id',
    'program_keahlian_id',
    'konsentrasi_keahlian_id',
    'tingkat',
    'nama',
    'wali_kelas_id',
    'sedang_pkl',
    'tanggal_mulai_pkl',
    'tanggal_selesai_pkl',
])]
class Kelas extends Model
{
    protected $table = 'kelas';

    protected function casts(): array
    {
        return [
            'sedang_pkl' => 'boolean',
            'tanggal_mulai_pkl' => 'date',
            'tanggal_selesai_pkl' => 'date',
        ];
    }

    /**
     * Apakah kelas ini berstatus sedang melaksanakan PKL pada tanggal tertentu?
     * - Jika `sedang_pkl` = false -> selalu false.
     * - Jika `tanggal_mulai_pkl` diisi dan tanggal < tanggal_mulai_pkl -> false (masih PBM reguler pra-PKL!).
     * - Jika `tanggal_selesai_pkl` diisi dan tanggal > tanggal_selesai_pkl -> false (sudah selesai PKL!).
     */
    public function sedangPklPada(?CarbonInterface $tanggal = null): bool
    {
        if (! $this->sedang_pkl) {
            return false;
        }

        $tgl = ($tanggal ? Carbon::instance($tanggal) : now())->copy()->startOfDay();

        if ($this->tanggal_mulai_pkl && $tgl->lt($this->tanggal_mulai_pkl->copy()->startOfDay())) {
            return false;
        }

        if ($this->tanggal_selesai_pkl && $tgl->gt($this->tanggal_selesai_pkl->copy()->startOfDay())) {
            return false;
        }

        return true;
    }

    /**
     * Apakah suatu periode rekap (mis. 1 bulan / 3 bulan) berada dalam masa PKL?
     * Bernilai true apabila akhir periode sudah masuk masa PKL dan awal periode tidak berada setelah selesai PKL
     * (khusus untuk bulan pra-PKL penuh seperti Agustus-Oktober sebelum 2 Nov, ini bernilai false sehingga arsip rekap tetap tampil).
     */
    public function sedangPklPeriode(CarbonInterface $mulai, CarbonInterface $selesai): bool
    {
        if (! $this->sedang_pkl) {
            return false;
        }

        $awal = Carbon::instance($mulai)->copy()->startOfDay();
        $akhir = Carbon::instance($selesai)->copy()->startOfDay();

        if ($this->tanggal_mulai_pkl && $akhir->lt($this->tanggal_mulai_pkl->copy()->startOfDay())) {
            return false;
        }

        if ($this->tanggal_selesai_pkl && $awal->gt($this->tanggal_selesai_pkl->copy()->startOfDay())) {
            return false;
        }

        return true;
    }

    /** @return BelongsTo<TahunAjaran, $this> */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    /** @return BelongsTo<ProgramKeahlian, $this> */
    public function programKeahlian(): BelongsTo
    {
        return $this->belongsTo(ProgramKeahlian::class);
    }

    /** @return BelongsTo<KonsentrasiKeahlian, $this> */
    public function konsentrasiKeahlian(): BelongsTo
    {
        return $this->belongsTo(KonsentrasiKeahlian::class);
    }

    /** @return BelongsTo<Guru, $this> */
    public function waliKelas(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'wali_kelas_id');
    }

    /** @return HasMany<AnggotaKelas, $this> */
    public function anggota(): HasMany
    {
        return $this->hasMany(AnggotaKelas::class)->orderBy('nomor_urut')->orderBy('id');
    }

    /** @return HasMany<Jadwal, $this> */
    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class);
    }

    /** @return HasMany<AgendaKelas, $this> */
    public function agendaKelas(): HasMany
    {
        return $this->hasMany(AgendaKelas::class);
    }

    /** @return HasMany<AbsensiHarian, $this> */
    public function absensiHarian(): HasMany
    {
        return $this->hasMany(AbsensiHarian::class);
    }
}
