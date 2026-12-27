<?php

namespace App\Actions\Documents;

use App\Actions\Concerns\ValidatesInput;
use App\Models\Document;

class UpdateDocument
{
    use ValidatesInput;

    /**
     * @param  array<string, mixed>  $input  any of title, body
     */
    public function handle(Document $document, array $input): Document
    {
        $document->update($this->validate($input, [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'body' => ['sometimes', ...$this->markdownRules()],
        ]));

        return $document;
    }
}
