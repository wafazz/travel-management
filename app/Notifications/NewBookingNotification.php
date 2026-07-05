<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewBookingNotification extends Notification
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'new_booking',
            'title' => 'New booking '.$this->booking->booking_ref,
            'message' => 'A booking for '.($this->booking->package->name ?? 'a package').' (RM '.number_format($this->booking->amount, 2).') was made under you.',
            'url' => route('admin.dashboard'), // agent-safe: recipients are agents, who can't open admin booking pages

        ];
    }
}
