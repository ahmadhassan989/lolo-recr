<?php

namespace App\Notifications;

use App\Models\Interview;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InterviewScheduled extends Notification
{
    use Queueable;

    public function __construct(public Interview $interview) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $type = ucfirst($this->interview->type).' interview';
        $name = trim(($notifiable->first_name ?? '').' '.($notifiable->last_name ?? ''));
        $message = (new MailMessage)
            ->subject('Interview invitation — '.config('app.name'))
            ->greeting('Hello '.($name !== '' ? $name : 'there').',')
            ->line('You are invited to a **'.$type.'** with '.config('app.name').'.')
            ->line('**Date & time:** '.$this->interview->interview_date->format('l, F j, Y \a\t g:i A'));

        if ($this->interview->interviewer) {
            $message->line('**Interviewer:** '.$this->interview->interviewer);
        }
        if ($this->interview->notes) {
            $message->line('**Notes:** '.$this->interview->notes);
        }

        $message->line('Please reply to this email to confirm your attendance.')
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
        $start = $this->interview->interview_date;
        $end = $start->copy()->addHour();
        $escape = fn (?string $value) => str_replace(
            ['\\', ',', ';', "\r\n", "\n"],
            ['\\\\', '\,', '\;', ' ', '\n'],
            (string) $value
        );

        $summary = $escape(ucfirst($this->interview->type).' interview — '.config('app.name'));
        $description = $escape('Interviewer: '.($this->interview->interviewer ?? '—')
            .($this->interview->notes ? ' | Notes: '.$this->interview->notes : ''));

        return implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.config('app.name').'//Interview//EN',
            'METHOD:REQUEST',
            'BEGIN:VEVENT',
            'UID:interview-'.$this->interview->id.'@'.parse_url(config('app.url'), PHP_URL_HOST),
            'DTSTAMP:'.$start->copy()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$start->copy()->utc()->format('Ymd\THis\Z'),
            'DTEND:'.$end->copy()->utc()->format('Ymd\THis\Z'),
            'SUMMARY:'.$summary,
            'DESCRIPTION:'.$description,
            'STATUS:CONFIRMED',
            'BEGIN:VALARM',
            'TRIGGER:-PT30M',
            'ACTION:DISPLAY',
            'DESCRIPTION:Interview reminder',
            'END:VALARM',
            'END:VEVENT',
            'END:VCALENDAR',
        ]);
    }
}
