<?php

namespace App\Support;

use Carbon\CarbonInterface;

class Ics
{
    /**
     * Build a minimal iCalendar (.ics) invite for a single event.
     */
    public static function event(
        string $uid,
        string $summary,
        CarbonInterface $start,
        CarbonInterface $end,
        ?string $description = null,
        ?string $location = null,
    ): string {
        $escape = fn (?string $value) => str_replace(
            ['\\', ',', ';', "\r\n", "\n"],
            ['\\\\', '\,', '\;', ' ', '\n'],
            (string) $value
        );

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.config('app.name').'//Events//EN',
            'METHOD:REQUEST',
            'BEGIN:VEVENT',
            'UID:'.$uid.'@'.parse_url(config('app.url'), PHP_URL_HOST),
            'DTSTAMP:'.$start->copy()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$start->copy()->utc()->format('Ymd\THis\Z'),
            'DTEND:'.$end->copy()->utc()->format('Ymd\THis\Z'),
            'SUMMARY:'.$escape($summary),
            'DESCRIPTION:'.$escape($description),
            'STATUS:CONFIRMED',
        ];

        if ($location) {
            $lines[] = 'LOCATION:'.$escape($location);
        }

        return implode("\r\n", array_merge($lines, [
            'BEGIN:VALARM',
            'TRIGGER:-PT30M',
            'ACTION:DISPLAY',
            'DESCRIPTION:'.$escape($summary),
            'END:VALARM',
            'END:VEVENT',
            'END:VCALENDAR',
        ]));
    }
}
