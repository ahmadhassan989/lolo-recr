<?php

namespace App\Notifications;

use App\Models\Enrollment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CourseCertified extends Notification
{
    use Queueable;

    public function __construct(public Enrollment $enrollment) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $course = $this->enrollment->course;
        $name = trim(($notifiable->first_name ?? '').' '.($notifiable->last_name ?? ''));

        return (new MailMessage)
            ->subject('Certificate issued — '.$course->title)
            ->greeting('Well done '.($name !== '' ? $name : 'graduate').'!')
            ->line('You completed **'.$course->title.'** and earned your certificate.')
            ->line('Certificate number: **'.$this->enrollment->certificate_no.'**')
            ->line('Your profile is now flagged as placement-ready for our partner real estate companies — we will contact you with matching opportunities.');
    }
}
