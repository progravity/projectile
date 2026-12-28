<?php

namespace App\Enums;

/**
 * The colors a user can have the app in. The values are in
 * resources/css/themes.css.
 */
enum ThemeColor: string
{
    case Copper = 'copper';
    case Blue = 'blue';
    case Plum = 'plum';
    case Teal = 'teal';

    public const self DEFAULT = self::Copper;

    public function label(): string
    {
        return match ($this) {
            self::Copper => __('Copper'),
            self::Blue => __('Blue'),
            self::Plum => __('Plum'),
            self::Teal => __('Teal'),
        };
    }
}
