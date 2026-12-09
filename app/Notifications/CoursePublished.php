<?php

namespace App\Notifications;

use App\Models\Course;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CoursePublished extends Notification
{
    use Queueable;

    public function __construct(public Course $course) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->course->title ?? $this->course->title_ar;

        return (new MailMessage)
            ->subject(__('careers.mail_pub_subject', ['course' => $title]))
            ->greeting(__('careers.mail_pub_greeting', ['name' => $notifiable->name]))
            ->line(__('careers.mail_pub_line', ['course' => $title]))
            ->action(__('careers.mail_pub_cta'), route('academy.show', $this->course))
            ->line(__('careers.mail_pub_hint'));
    }
}
