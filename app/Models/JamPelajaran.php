<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['hari', 'jam_ke', 'waktu_mulai', 'waktu_selesai', 'keterangan'])]
class JamPelajaran extends Model
{
    protected $table = 'jam_pelajaran';
}
