<?php

namespace App\Notifications;

use App\Models\Campaign;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CampaignCompletedNotification extends Notification
{
    public function __construct(public Campaign $campaign) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $c = $this->campaign;

        return (new MailMessage)
            ->subject("Campaign “{$c->name}” completed")
            ->line("Your campaign “{$c->name}” has finished.")
            ->line("Total: {$c->total} · Delivered: {$c->delivered} · Failed: {$c->failed}")
            ->action('View campaign', route('campaigns.show', $c));
    }
}
