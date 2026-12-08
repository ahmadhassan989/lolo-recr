<?php

namespace App\Notifications;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApplicationReceived extends Notification
{
    use Concerns\LocalizedMail, Queueable;

    public function __construct(public Application $application) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $l = $this->localeFor($notifiable);
        $job = $this->application->job;
        $jobTitle = $job->loc('title', $l) ?? 'the position';
        $name = trim(($notifiable->first_name ?? '').' '.($notifiable->last_name ?? ''));

        return (new MailMessage)
            ->subject($this->mailT('mail_app_subject', ['job' => $jobTitle], $l))
            ->greeting($this->mailT('mail_greeting', ['name' => $name !== '' ? $name : __('careers.mail_there', [], $l)], $l))
            ->line($this->mailT('mail_app_received', ['job' => $jobTitle, 'app' => config('app.name')], $l))
            ->line($this->mailT('mail_app_review', [], $l))
            ->line($this->mailT('mail_app_ref', ['id' => $this->application->id], $l));
    }
}
