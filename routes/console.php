<?php

use Illuminate\Support\Facades\Schedule;

// Kirim pengingat akhir bulan & audit 3 bulanan setiap pagi pukul 07:00 WIB
Schedule::command('agenda:kirim-pengingat')->dailyAt('07:00');
