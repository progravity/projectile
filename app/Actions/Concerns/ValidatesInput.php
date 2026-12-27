<?php

namespace App\Actions\Concerns;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

trait ValidatesInput
{
    /**
     * The longest Markdown text a field accepts.
     */
    private const int MARKDOWN_MAX = 100_000;

    /**
     * Fields holding Markdown, where leading spaces have a meaning.
     */
    private const array MARKDOWN_FIELDS = ['description', 'agent_notes', 'body'];

    /**
     * Validate an action's input, whichever page or tool it came from. Text is
     * trimmed and empty text becomes null, as it would be for a form request.
     *
     * @param  array<string, mixed>  $input
     * @param  array<string, array<int, mixed>>  $rules
     * @param  array<string, string>  $messages
     * @return array<string, mixed>
     */
    protected function validate(array $input, array $rules, array $messages = []): array
    {
        $prepared = [];

        foreach ($input as $key => $value) {
            if (is_string($value)) {
                $trimmed = Str::trim($value);
                $value = $trimmed === '' ? null : (in_array($key, self::MARKDOWN_FIELDS, true) ? $value : $trimmed);
            }

            $prepared[$key] = $value;
        }

        return Validator::make($prepared, $rules, $messages)->validate();
    }

    /**
     * @return array<int, string>
     */
    protected function markdownRules(): array
    {
        return ['nullable', 'string', 'max:'.self::MARKDOWN_MAX];
    }
}
