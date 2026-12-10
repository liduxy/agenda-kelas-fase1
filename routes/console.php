<?php

use Illuminate\Support\Facades\Schedule;

// Kirim pengingat harian pukul 15:15 WIB kepada guru & KM/Sekretaris yang belum mengisi hari itu, serta akhir bulan ke wali kelas
Schedule::command('agenda:kirim-pengingat')->weekdays()->at('15:15');
