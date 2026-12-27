<?php

namespace App\Actions\Issues;

use App\Actions\Concerns\ValidatesInput;
use App\Contracts\Author;
use App\Models\Comment;
use App\Models\Issue;
use Illuminate\Database\Eloquent\Model;

class AddComment
{
    use ValidatesInput;

    /**
     * @param  array<string, mixed>  $input  body
     */
    public function handle(Issue $issue, Author&Model $author, array $input): Comment
    {
        $comment = $issue->comments()->make($this->validate($input, [
            'body' => ['required', ...$this->markdownRules()],
        ]));
        $comment->account_id = $issue->account_id;
        $comment->author()->associate($author);
        $comment->save();

        return $comment;
    }
}
