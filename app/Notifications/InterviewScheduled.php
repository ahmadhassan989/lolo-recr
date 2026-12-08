<?php

namespace App\Notifications;

use App\Models\Interview;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InterviewScheduled extends Notification
{
    use Concerns\LocalizedMail, Queueable;

    public function __construct(public Interview $interview) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $l = $this->localeFor($notifiable);
        $type = __('careers.mail_int_type_'.$this->interview->type, [], $l);
        $name = trim(($notifiable->first_name ?? '').' '.($notifiable->last_name ?? ''));
        $message = (new MailMessage)
            ->subject($this->mailT('mail_int_subject', ['app' => config('app.name')], $l))
            ->greeting($this->mailT('mail_greeting', ['name' => $name !== '' ? $name : __('careers.mail_there', [], $l)], $l))
            ->line($this->mailT('mail_int_invite', ['type' => $type, 'app' => config('app.name')], $l))
            ->line('**'.$this->mailT('mail_int_when', [], $l).':** '.$this->interview->interview_date->format('l, F j, Y \a\t g:i A'));

        if ($this->interview->interviewer) {
            $message->line('**'.$this->mailT('mail_int_interviewer', [], $l).':** '.$this->interview->interviewer);
        }
        if ($this->interview->notes) {
            $message->line('**'.$this->mailT('mail_int_notes', [], $l).':** '.$this->interview->notes);
        }

        $message->line($this->mailT('mail_int_confirm', [], $l))
            ->attachData($this->buildIcs(), 'interview-'.$this->interview->id.'.ics', [
                'mime' => 'text/calendar; charset=UTF-8; method=REQUEST',
            ]);

        return $message;
    }

    /**
     * Build a minimal iCalendar (.ics) invite for the interview.
     */
    protected function buildIcs(): string
    {
        return \App\Support\Ics::event(
            uid: 'interview-'.$this->interview->id,
            summary: ucfirst($this->interview->type).' interview — '.config('app.name'),
            start: $this->interview->interview_date,
            end: $this->interview->interview_date->copy()->addHour(),
            description: 'Interviewer: '.($this->interview->interviewer ?? '—')
                .($this->interview->notes ? ' | Notes: '.$this->interview->notes : ''),
        );
    }
}
