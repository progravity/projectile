<?php

namespace App\Enums;

/**
 * A fact about how work is done in a repo. The account holds each one, and a
 * project may override it.
 */
enum WorkflowFact: string
{
    case Repository = 'repository';
    case MainBranch = 'main_branch';
    case QuickChecks = 'quick_checks';
    case FinalChecks = 'final_checks';
    case MigrateCommand = 'migrate_command';
    case Skills = 'skills';
    case ProtectedPaths = 'protected_paths';
    case Notes = 'notes';

    public function label(): string
    {
        return match ($this) {
            self::Repository => __('Repository'),
            self::MainBranch => __('Main branch'),
            self::QuickChecks => __('Quick checks'),
            self::FinalChecks => __('Final checks'),
            self::MigrateCommand => __('Migrate command'),
            self::Skills => __('Skills to use'),
            self::ProtectedPaths => __('Paths that must never be edited'),
            self::Notes => __('Notes'),
        };
    }

    public function isOneLine(): bool
    {
        return in_array($this, [self::Repository, self::MainBranch, self::MigrateCommand], true);
    }
}
