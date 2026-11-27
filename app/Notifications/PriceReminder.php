<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class PriceReminder extends Notification
{
    /** @param Collection<int, \App\Models\Listing> $listings */
    public function __construct(public Collection $listings) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $days = config('davao.price_stale_days', 60);
        $mail = (new MailMessage)
            ->subject('Are your prices still correct?')
            ->greeting("Hi {$notifiable->name},")
            ->line("These listings have not had their price confirmed in over {$days} days. Students see a \"may be outdated\" warning until you confirm:");

        foreach ($this->listings as $listing) {
            $mail->line("• {$listing->name}");
        }

        return $mail->action('Confirm prices', url('/owner'))->line('It takes one click per listing.');
    }
}
