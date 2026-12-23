<?php

namespace App\Support;

/** Adds the fix to a form error on superadmin and owner pages. */
class ErrorHint
{
    private const HINTS = [
        'already been taken' => 'Enter a different one.',
        'is required' => 'Fill in this field.',
        'must match' => 'Type the same password in both boxes.',
        'confirmation' => 'Type the same password in both boxes.',
        'valid email' => 'Use a format like name@example.com.',
        'at least' => 'Enter a longer or higher value.',
        'greater than' => 'Enter a smaller value.',
        'selected' => 'Choose an option from the list.',
        'must be a number' => 'Use digits only.',
        'must be an image' => 'Choose a JPG or PNG file.',
        'current password is incorrect' => 'Retype it and check Caps Lock.',
    ];

    public static function add(string $message): string
    {
        foreach (self::HINTS as $needle => $hint) {
            if (stripos($message, $needle) !== false) {
                return rtrim($message, '.').'. '.$hint;
            }
        }

        return $message;
    }
}
