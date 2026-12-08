<?php

namespace App\Notifications;

use App\Models\Enrollment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EnrollmentReceived extends Notification
{
    use Concerns\LocalizedMail, Queueable;

    public function __construct(public Enrollment $enrollment) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $l = $this->localeFor($notifiable);
        $course = $this->enrollment->course;
        $name = trim(($notifiable->first_name ?? '').' '.($notifiable->last_name ?? ''));

        return (new MailMessage)
            ->subject($this->mailT('mail_enroll_subject', ['course' => $course->loc('title', $l)], $l))
            ->greeting($this->mailT('mail_greeting', ['name' => $name !== '' ? $name : __('careers.mail_there', [], $l)], $l))
            ->line($this->mailT('mail_enroll_received', ['course' => $course->loc('title', $l), 'app' => config('app.name')], $l))
            ->line($this->mailT('mail_enroll_review', [], $l))
            ->line($this->mailT('mail_enroll_ref', ['id' => $this->enrollment->id], $l));
    }
}
