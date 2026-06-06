<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowBalanceNotification extends Notification
{
    public function __construct(public float $balance) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Low balance warning')
            ->line('Your account balance is running low: '.number_format($this->balance, 2).'.')
            ->action('Top up', route('payments.create'))
            ->line('Top up to avoid interruption to your campaigns.');
    }
}
