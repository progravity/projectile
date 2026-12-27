<?php

namespace App\Enums;

/**
 * What an integration may change. Every role reads everything.
 */
enum IntegrationRole: string
{
    case Planner = 'planner';
    case Builder = 'builder';

    public function label(): string
    {
        return match ($this) {
            self::Planner => __('Planner'),
            self::Builder => __('Builder'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Planner => __('Can change everything. Meant for planning in chat.'),
            self::Builder => __('Can create issues, comment, and write runs, follow-ups and Pick up here. Meant for Claude Code.'),
        };
    }
}
