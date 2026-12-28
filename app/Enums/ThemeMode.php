<?php

namespace App\Enums;

/**
 * Whether a user has the app light, dark, or as their device is set.
 */
enum ThemeMode: string
{
    case Light = 'light';
    case Dark = 'dark';
    case System = 'system';

    public const self DEFAULT = self::System;

    public function label(): string
    {
        return match ($this) {
            self::Light => __('Light'),
            self::Dark => __('Dark'),
            self::System => __('System'),
        };
    }
}
