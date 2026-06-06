<?php

namespace App\Notifications;

use App\Models\Setting;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $app = Setting::get('app_name', config('app.name'));

        // Admin-editable DB template takes precedence.
        if ($t = \App\Models\EmailTemplate::byKey('welcome')) {
            $r = $t->render(['name' => $notifiable->name, 'app_name' => $app, 'url' => route('home')]);
            return (new MailMessage)->subject($r['subject'])->line($r['body'])->action('Open dashboard', route('home'));
        }

        return (new MailMessage)
            ->subject("Welcome to {$app}")
            ->greeting("Welcome, {$notifiable->name}!")
            ->line("Your {$app} account is ready.")
            ->action('Open dashboard', route('home'))
            ->line('Start by adding contacts and sending your first campaign.');
    }
}
