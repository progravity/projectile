<?php

namespace App\Actions\Documents;

use App\Models\Document;
use Illuminate\Validation\ValidationException;

class FeatureDocument
{
    /**
     * Show a document on its project's home page, or stop showing it.
     */
    public function handle(Document $document, bool $featured): Document
    {
        if ($featured && $document->project_id === null) {
            throw ValidationException::withMessages([
                'featured' => __('Only a document in a project can be featured.'),
            ]);
        }

        $document->is_featured = $featured;
        $document->save();

        return $document;
    }
}
