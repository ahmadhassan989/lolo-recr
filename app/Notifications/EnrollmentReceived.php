<?php

namespace App\Notifications;

use App\Models\Enrollment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EnrollmentReceived extends Notification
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
            ->subject('Enrollment request received — '.$course->title)
            ->greeting('Hello '.($name !== '' ? $name : 'there').',')
            ->line('We received your enrollment request for **'.$course->title.'** at '.config('app.name').'.')
            ->line('Our admissions team will review it and activate your student account shortly.')
            ->line('Enrollment reference: #'.$this->enrollment->id);
    }
}
