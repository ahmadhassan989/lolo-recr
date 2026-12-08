<?php

namespace App\Notifications;

use App\Models\JobOffer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class JobOfferSent extends Notification
{
    use Concerns\LocalizedMail, Queueable;

    public function __construct(public JobOffer $offer) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $l = $this->localeFor($notifiable);
        $this->offer->loadMissing(['candidate', 'project', 'creator']);
        $name = trim(($notifiable->first_name ?? '').' '.($notifiable->last_name ?? ''));

        $message = (new MailMessage)
            ->subject($this->mailT('mail_offer_subject', ['title' => $this->offer->position_title, 'app' => config('app.name')], $l))
            ->greeting($this->mailT('mail_greeting', ['name' => $name !== '' ? $name : __('careers.mail_there', [], $l)], $l))
            ->line($this->mailT('mail_offer_line', ['title' => $this->offer->position_title], $l));

        if ($this->offer->salary) {
            $message->line('**'.$this->mailT('mail_offer_salary', [], $l).':** '.number_format((float) $this->offer->salary, 2).' '.$this->offer->currency);
        }
        if ($this->offer->start_date) {
            $message->line('**'.$this->mailT('mail_offer_start', [], $l).':** '.$this->offer->start_date->format('F j, Y'));
        }
        if ($this->offer->contract_duration) {
            $message->line('**'.$this->mailT('mail_offer_duration', [], $l).':** '.$this->offer->contract_duration);
        }

        $message->line($this->mailT('mail_offer_attach', [], $l));

        try {
            $pdf = Pdf::loadView('pdf.job_offer', ['offer' => $this->offer]);
            $message->attachData($pdf->output(), 'JobOffer-'.$this->offer->id.'.pdf', ['mime' => 'application/pdf']);
        } catch (\Throwable $e) {
            report($e);
        }

        return $message;
    }
}
