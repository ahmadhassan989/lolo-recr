<?php

namespace App\Notifications;

use App\Models\CourseSession;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SessionScheduled extends Notification
{
    use Queueable;

    public function __construct(public CourseSession $session) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $session = $this->session;
        $name = trim(($notifiable->first_name ?? '').' '.($notifiable->last_name ?? ''));

        $message = (new MailMessage)
            ->subject('New live session — '.$session->course->title)
            ->greeting('Hello '.($name !== '' ? $name : 'there').',')
            ->line('A live session has been scheduled for your course **'.$session->course->title.'**.')
            ->line('**Session:** '.$session->title)
            ->line('**Date & time:** '.$session->session_at->format('l, F j, Y \a\t g:i A'))
            ->line('**Duration:** '.$session->duration_minutes.' minutes');

        if ($session->instructor) {
            $message->line('**Instructor:** '.$session->instructor);
        }
        if ($session->meeting_url) {
            $message->action('Join session', $session->meeting_url);
        } elseif ($session->location) {
            $message->line('**Location:** '.$session->location);
        }

        return $message
            ->line('See you there!')
            ->attachData($this->buildIcs(), 'session-'.$session->id.'.ics', [
                'mime' => 'text/calendar; charset=UTF-8; method=REQUEST',
            ]);
    }

    protected function buildIcs(): string
    {
        $session = $this->session;

        return \App\Support\Ics::event(
            uid: 'session-'.$session->id,
            summary: $session->title.' — '.$session->course->title,
            start: $session->session_at,
            end: $session->session_at->copy()->addMinutes($session->duration_minutes),
            description: 'Live session for '.$session->course->title
                .($session->instructor ? ' | Instructor: '.$session->instructor : '')
                .($session->meeting_url ? ' | Join: '.$session->meeting_url : ''),
            location: $session->location ?? $session->meeting_url,
        );
    }
}
