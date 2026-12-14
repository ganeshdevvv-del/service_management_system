<?php

namespace App\Exports;

class SpreadsheetText
{
    public static function safeCell(?string $value): string
    {
        $value ??= '';

        if (preg_match('/^[\s=+\-@]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
