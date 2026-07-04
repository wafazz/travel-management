<?php

namespace App\Notifications;

use App\Models\Withdrawal;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WithdrawalStatusNotification extends Notification
{
    use Queueable;

    public function __construct(public Withdrawal $withdrawal) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'withdrawal_status',
            'title' => 'Withdrawal '.$this->withdrawal->status,
            'message' => 'Your withdrawal #'.$this->withdrawal->id.' of RM '.number_format($this->withdrawal->amount, 2).' is now '.$this->withdrawal->status.'.',
            'url' => route('admin.wallet.index'),
        ];
    }
}
