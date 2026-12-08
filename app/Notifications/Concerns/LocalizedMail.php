<?php

namespace App\Notifications\Concerns;

trait LocalizedMail
{
    /**
     * The recipient's stored UI locale ('en' default) — emails follow
     * the language the candidate browsed/applied in.
     */
    protected function localeFor(object $notifiable): string
    {
        $locale = $notifiable->locale ?? null;

        return in_array($locale, ['en', 'ar'], true) ? $locale : 'en';
    }

    /**
     * Translate a careers.* key for the recipient's locale.
     */
    protected function mailT(string $key, array $replace, string $locale): string
    {
        return __('careers.'.$key, $replace, $locale);
    }
}
