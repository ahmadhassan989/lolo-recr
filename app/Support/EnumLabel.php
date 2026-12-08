<?php

namespace App\Support;

/**
 * Locale-aware label for enum values stored in the DB
 * (statuses, types, roles, levels...). Falls back to a
 * humanised English form when no translation exists.
 */
class EnumLabel
{
    public static function of(?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $key = 'admin.enum_'.$value;

        return trans()->has($key) ? __($key) : ucfirst(str_replace('_', ' ', $value));
    }
}
