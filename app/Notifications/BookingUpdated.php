<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private Booking $booking, private string $title, private string $body)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return config('pinjam.email_notifications') ? ['database', 'mail'] : ['database'];
    }

    /**
     * Lonceng dalam aplikasi ditulis langsung supaya tidak bergantung pada queue worker.
     *
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return ['booking_id' => $this->booking->id, 'title' => $this->title, 'body' => $this->body];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title)
            ->greeting("Halo {$notifiable->name},")
            ->line($this->body)
            ->action('Buka pinjaman', route('bookings.show', $this->booking))
            ->salutation('Pinjam Dong');
    }
}
