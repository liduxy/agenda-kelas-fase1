<?php

namespace App\Enums;

enum Peran: string
{
    case Developer = 'developer';
    case Admin = 'admin';
    case Pimpinan = 'pimpinan';
    case Guru = 'guru';
    case Siswa = 'siswa';

    public function label(): string
    {
        return match ($this) {
            self::Developer => 'Master Developer',
            self::Admin => 'Admin / Tata Usaha',
            self::Pimpinan => 'Pimpinan (Kepsek/Wakasek/Ka. TU)',
            self::Guru => 'Guru',
            self::Siswa => 'Siswa',
        };
    }

    public function aksesPenuh(): bool
    {
        return in_array($this, [self::Developer, self::Admin, self::Pimpinan], true);
    }

    /** @return array<int, array{value: string, label: string}> */
    public static function opsi(): array
    {
        return array_map(fn (self $p) => ['value' => $p->value, 'label' => $p->label()], self::cases());
    }
}
