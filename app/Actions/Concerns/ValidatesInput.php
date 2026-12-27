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
     * Validate an action's input, whichever page or tool it came from. Text is
     * trimmed and empty text becomes null, as it would be for a form request.
     * Markdown is not trimmed, because its leading spaces have a meaning.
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
                $value = $trimmed === '' ? null : ($this->isMarkdown($rules[$key] ?? []) ? $value : $trimmed);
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

    /**
     * Rules for text kept to one line.
     *
     * @return array<int, string>
     */
    protected function oneLineRules(): array
    {
        return ['string', 'max:255', 'not_regex:/\R/u'];
    }

    /**
     * @return array<string, string>
     */
    protected function oneLineMessages(): array
    {
        return ['not_regex' => __('The :attribute must be one line.')];
    }

    /**
     * Rules for a time cap, up to a week.
     *
     * @return array<int, string>
     */
    protected function timeCapRules(): array
    {
        return ['nullable', 'integer', 'between:1,168'];
    }

    /**
     * @param  array<int, mixed>  $rules
     */
    private function isMarkdown(array $rules): bool
    {
        return in_array('max:'.self::MARKDOWN_MAX, $rules, true);
    }
}
