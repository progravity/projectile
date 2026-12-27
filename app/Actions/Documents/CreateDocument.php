<?php

namespace App\Actions\Documents;

use App\Actions\Concerns\ValidatesInput;
use App\Contracts\Author;
use App\Models\Account;
use App\Models\Document;
use App\Models\Project;
use Illuminate\Database\Eloquent\Model;

class CreateDocument
{
    use ValidatesInput;

    /**
     * Add a document to a project, or to the whole account.
     *
     * @param  array<string, mixed>  $input  title, body
     */
    public function handle(Account|Project $owner, Author&Model $author, array $input): Document
    {
        $document = new Document($this->validate($input, [
            'title' => ['required', 'string', 'max:255'],
            'body' => $this->markdownRules(),
        ]));

        if ($owner instanceof Project) {
            $document->account_id = $owner->account_id;
            $document->project()->associate($owner);
        } else {
            $document->account()->associate($owner);
        }

        $document->author()->associate($author);
        $document->save();

        return $document;
    }
}
