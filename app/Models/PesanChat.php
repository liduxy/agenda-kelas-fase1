<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['percakapan_chat_id', 'pengirim', 'isi', 'jumlah_token', 'metadata'])]
class PesanChat extends Model
{
    protected $table = 'pesan_chat';

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }

    /** @return BelongsTo<PercakapanChat, $this> */
    public function percakapan(): BelongsTo
    {
        return $this->belongsTo(PercakapanChat::class, 'percakapan_chat_id');
    }
}
