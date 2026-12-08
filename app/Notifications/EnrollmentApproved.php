<?php

namespace App\Notifications;

use App\Models\Enrollment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EnrollmentApproved extends Notification
{
    use Queueable;

    public function __construct(public Enrollment $enrollment, public ?string $temporaryPassword = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $course = $this->enrollment->course;
        $mail = (new MailMessage)
            ->subject('You are enrolled — '.$course->title)
            ->greeting('Congratulations!')
            ->line('Your enrollment in **'.$course->title.'** has been approved.')
            ->line('Sign in to your student portal to start learning.')
            ->action('Open student portal', route('learn.index'));

        if ($this->temporaryPassword) {
            $mail->line('Email: '.$notifiable->email)
                ->line('Temporary password: **'.$this->temporaryPassword.'**')
                ->line('Please change your password after signing in.');
        }

        return $mail;
    }
}
