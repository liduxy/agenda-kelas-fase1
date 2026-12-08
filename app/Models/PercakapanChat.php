<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['pengguna_id', 'judul'])]
class PercakapanChat extends Model
{
    protected $table = 'percakapan_chat';

    /** @return BelongsTo<User, $this> */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    /** @return HasMany<PesanChat, $this> */
    public function pesan(): HasMany
    {
        return $this->hasMany(PesanChat::class)->orderBy('id');
    }
}
