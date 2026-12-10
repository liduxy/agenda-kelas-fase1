<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PengingatAgendaNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $judul,
        public readonly string $pesan,
        public readonly ?string $tautan = null,
        public readonly string $jenis = 'peringatan',
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if (config('mail.default') !== 'array' && ! empty($notifiable->email)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('[SMKN 1 Kawali] '.$this->judul)
            ->greeting('Halo, '.($notifiable->nama ?? 'Bapak/Ibu').',')
            ->line($this->pesan);

        if ($this->tautan) {
            $mail->action('Buka Aplikasi', url($this->tautan));
        }

        return $mail->salutation('Sistem Buku Agenda Kelas — SMK Negeri 1 Kawali');
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'judul' => $this->judul,
            'pesan' => $this->pesan,
            'tautan' => $this->tautan,
            'jenis' => $this->jenis,
        ];
    }
}
