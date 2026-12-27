<?php

namespace App\Contracts;

/**
 * Whoever can write issues, comments, documents, epics and runs. Authors are stored as a
 * polymorphic relation, so a model other than User can be one: implement this
 * and add the model to the morph map in AppServiceProvider.
 */
interface Author
{
    /**
     * The name shown beside what this author wrote.
     */
    public function authorName(): string;
}
