<?php

namespace App\Models\Concerns;

/**
 * Bilingual content fields: every localized field is stored as
 * {field}_ar (required, primary) and {field}_en (optional).
 *
 * loc('title')        → value in the app locale, falling back ar → en
 * loc('title', 'ar')  → value in an explicit locale (emails, PDFs)
 *
 * Virtual accessors keep legacy reads working: $model->title == loc('title')
 */
trait HasLocalizedFields
{
    public function loc(string $field, ?string $locale = null): mixed
    {
        $locale ??= app()->getLocale();
        $value = $this->getAttribute("{$field}_{$locale}");

        if ($value === null || $value === '') {
            $value = $this->getAttribute("{$field}_ar");
        }
        if ($value === null || $value === '') {
            $value = $this->getAttribute("{$field}_en");
        }

        return $value;
    }
}
