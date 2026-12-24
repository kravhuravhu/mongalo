<?php

namespace App\Support;

/** Prevent spreadsheet applications from treating customer CSV cells as formulas. */
final class CsvExportSafety
{
    public static function neutralize(mixed $value): mixed
    {
        if (!is_string($value) || $value === '') {
            return $value;
        }

        // Leading whitespace and line separators must not bypass the guard.
        if (preg_match('/\A[\x00-\x20]*[=+\-@]/', $value)
            || preg_match('/\A[\t\r\n]/', $value)) {
            return "'" . $value;
        }

        return $value;
    }
}
