<?php

namespace App\Notifications;

use App\Models\Enrollment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EnrollmentApproved extends Notification
{
    use Concerns\LocalizedMail, Queueable;

    public function __construct(public Enrollment $enrollment, public ?string $temporaryPassword = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $l = $this->localeFor($notifiable);
        $course = $this->enrollment->course;
        $mail = (new MailMessage)
            ->subject($this->mailT('mail_approved_subject', ['course' => $course->loc('title', $l)], $l))
            ->greeting($this->mailT('mail_approved_greeting', [], $l))
            ->line($this->mailT('mail_approved_line', ['course' => $course->loc('title', $l)], $l))
            ->line($this->mailT('mail_approved_signin', [], $l))
            ->action($this->mailT('mail_approved_cta', [], $l), route('learn.index'));

        if ($this->temporaryPassword) {
            $mail->line(__('careers.email', [], $l).': '.$notifiable->email)
                ->line($this->mailT('mail_approved_temp_pass', ['pass' => $this->temporaryPassword], $l))
                ->line($this->mailT('mail_approved_change_pass', [], $l));
        }

        return $mail;
    }
}
