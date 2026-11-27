<?php

namespace App\Notifications;

use App\Models\Inquiry;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewInquiry extends Notification
{
    public function __construct(public Inquiry $inquiry) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $i = $this->inquiry;

        return (new MailMessage)
            ->subject("New inquiry about {$i->listing->name}")
            ->greeting("Hi {$notifiable->name},")
            ->line("{$i->name} is interested in {$i->listing->name}.")
            ->line("Phone: {$i->phone}".($i->email ? " | Email: {$i->email}" : ''))
            ->when($i->visit_date, fn ($m) => $m->line('Wants to visit: '.$i->visit_date->format('M j, Y')))
            ->when($i->move_in_date, fn ($m) => $m->line('Planned move-in: '.$i->move_in_date->format('M j, Y')))
            ->line('"'.$i->message.'"')
            ->action('Open your inbox', url('/owner'));
    }
}
