<?php

namespace App\Notifications;

use App\Models\CourseSession;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SessionScheduled extends Notification
{
    use Concerns\LocalizedMail, Queueable;

    public function __construct(public CourseSession $session) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $l = $this->localeFor($notifiable);
        $session = $this->session;
        $name = trim(($notifiable->first_name ?? '').' '.($notifiable->last_name ?? ''));

        $message = (new MailMessage)
            ->subject($this->mailT('mail_sess_subject', ['course' => $session->course->loc('title', $l)], $l))
            ->greeting($this->mailT('mail_greeting', ['name' => $name !== '' ? $name : __('careers.mail_there', [], $l)], $l))
            ->line($this->mailT('mail_sess_line', ['course' => $session->course->loc('title', $l)], $l))
            ->line('**'.$this->mailT('mail_sess_session', [], $l).':** '.$session->loc('title', $l))
            ->line('**'.$this->mailT('mail_int_when', [], $l).':** '.$session->session_at->format('l, F j, Y \a\t g:i A'))
            ->line('**'.$this->mailT('mail_sess_duration', [], $l).':** '.$session->duration_minutes.' '.$this->mailT('mail_sess_minutes', [], $l));

        if ($session->instructor) {
            $message->line('**'.$this->mailT('mail_int_interviewer', [], $l).':** '.$session->instructor);
        }
        if ($session->meeting_url) {
            $message->action($this->mailT('mail_sess_join', [], $l), $session->meeting_url);
        } elseif ($session->location) {
            $message->line('**'.$this->mailT('mail_sess_location', [], $l).':** '.$session->loc('location', $l));
        }

        return $message
            ->line($this->mailT('mail_sess_seeyou', [], $l))
            ->attachData($this->buildIcs($l), 'session-'.$session->id.'.ics', [
                'mime' => 'text/calendar; charset=UTF-8; method=REQUEST',
            ]);
    }

    protected function buildIcs(string $l): string
    {
        $session = $this->session;

        return \App\Support\Ics::event(
            uid: 'session-'.$session->id,
            summary: $session->loc('title', $l).' — '.$session->course->loc('title', $l),
            start: $session->session_at,
            end: $session->session_at->copy()->addMinutes($session->duration_minutes),
            description: 'Live session for '.$session->course->loc('title', $l)
                .($session->instructor ? ' | Instructor: '.$session->instructor : '')
                .($session->meeting_url ? ' | Join: '.$session->meeting_url : ''),
            location: $session->loc('location', $l) ?? $session->meeting_url,
        );
    }
}
