<?php

namespace App\Notifications;

use App\Models\Enrollment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CourseCertified extends Notification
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
            ->subject($this->mailT('mail_cert_subject', ['course' => $course->loc('title', $l)], $l))
            ->greeting($this->mailT('mail_cert_greeting', ['name' => $name !== '' ? $name : __('careers.mail_graduate', [], $l)], $l))
            ->line($this->mailT('mail_cert_done', ['course' => $course->loc('title', $l)], $l))
            ->line($this->mailT('mail_cert_number', ['no' => $this->enrollment->certificate_no], $l))
            ->line($this->mailT('mail_cert_pool', [], $l));
    }
}
