<?php

namespace App\Notifications;

use App\Models\Permohonan\Permohonan;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PendaftaranNotification extends Notification implements ShouldBroadcast
{
    // use Queueable;

    public $permohonan;
    public $user;

    public function __construct(Permohonan $permohonan, User $user)
    {
        $this->permohonan = $permohonan;
        $this->user = $user;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable): array
    {
        // return ['database', 'broadcast'];
        return ['broadcast'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    // public function toMail($notifiable)
    // {
    //     return (new MailMessage)
    //         ->line('The introduction to the notification.')
    //         ->action('Notification Action', url('/'))
    //         ->line('Thank you for using our application!');
    // }

    public function toArray($notifiable)
    {
        return [
            'permohonan' => $this->pendaftaran,
            'user_id' => $this->user->id,
            'user_name' => $this->user->name,
            // 'created_at' => $this->pendaftaran->created_at
        ];
    }

    public function toBroadcast($notifiable): BroadcastMessage
    {
        return new BroadcastMessage([
            'permohonan' => $this->pendaftaran,
            'user_id' => $this->user->id,
            'user_name' => $this->user->name,
            // 'created_at' => $this->pendaftaran->created_at
        ]);
    }
}
