<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CommissionPromotedNotification extends Notification
{
    use Queueable;

    public function __construct(public float $amount, public int $runId) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'commission_promoted',
            'title' => 'Commission credited',
            'message' => 'RM '.number_format($this->amount, 2).' commission was credited to your wallet (run #'.$this->runId.').',
            'url' => route('admin.wallet.index'),
        ];
    }
}
