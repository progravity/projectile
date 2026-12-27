<?php

namespace App\Enums;

/**
 * What a status means to the application, whatever the account names it.
 */
enum StatusKind: string
{
    case Backlog = 'backlog';
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case InReview = 'in_review';
    case Done = 'done';
    case Canceled = 'canceled';

    /**
     * The name a new account starts with.
     */
    public function defaultName(): string
    {
        return match ($this) {
            self::Backlog => 'Backlog',
            self::Todo => 'Todo',
            self::InProgress => 'In Progress',
            self::InReview => 'In Review',
            self::Done => 'Done',
            self::Canceled => 'Canceled',
        };
    }
}
