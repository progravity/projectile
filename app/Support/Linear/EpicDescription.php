<?php

namespace App\Support\Linear;

use Illuminate\Support\Str;

/**
 * The description of an epic, read by the headings of the Epic template.
 */
class EpicDescription
{
    private const array PARTS = [
        'outcome' => 'outcome',
        'done means' => 'done_means',
        'not part of this epic' => 'not_included',
        'after the run' => 'after_run',
    ];

    private const array SECTIONS = ['run order', 'not in the run', 'run settings'];

    private const array SETTINGS = [
        'repo' => 'repository',
        'repository' => 'repository',
        'branch' => 'branch',
        'commit message' => 'commit_message_form',
        'commit message form' => 'commit_message_form',
        'time cap' => 'time_cap_hours',
    ];

    /** Whether it has any of the template's sections. */
    public bool $followsTemplate = false;

    /** @var array<string, string|int> The epic's fields, by column. */
    public array $fields = [];

    /** @var list<array{issue: string, text: string}> */
    public array $runOrder = [];

    /** @var list<array{issue: string, text: string}> */
    public array $leftOut = [];

    /** @var list<string> Text with no field of its own, under its headings. It ends the outcome. */
    public array $unused = [];

    /**
     * @param  string  $markdown  With its links to issues already turned into identifiers.
     */
    public function __construct(string $markdown)
    {
        $sections = $this->sections($markdown);
        $this->followsTemplate = array_filter(array_column($sections, 'name')) !== [];

        if (! $this->followsTemplate) {
            if (trim($markdown) !== '') {
                $this->fields['outcome'] = trim($markdown);
            }

            return;
        }

        foreach ($sections as ['name' => $name, 'heading' => $heading, 'text' => $text]) {
            $rest = '';

            match (true) {
                $text === '' => null,
                $name === 'run order' => [$this->runOrder, $rest] = $this->table($text, ['what it delivers', 'delivers'], $this->runOrder),
                $name === 'not in the run' => [$this->leftOut, $rest] = $this->table($text, ['why', 'reason'], $this->leftOut),
                $name === 'run settings' => $rest = $this->readSettings($text),
                $name !== null && isset(self::PARTS[$name]) => $this->fields[self::PARTS[$name]] = ltrim(($this->fields[self::PARTS[$name]] ?? '')."\n\n{$text}"),
                // The template's own first line, which only points at the template.
                preg_match('/\AThis project follows the \[?Epic template\b[^\n]*\z/', $text) === 1 => null,
                default => $rest = $text,
            };

            if ($rest !== '') {
                $this->unused[] = ltrim("{$heading}\n\n{$rest}");
            }
        }

        if ($this->unused !== []) {
            $this->fields['outcome'] = ltrim(implode("\n\n", [$this->fields['outcome'] ?? '', ...$this->unused]));
        }
    }

    /**
     * The text under each heading of the template. Anything else has no name.
     *
     * @return list<array{name: string|null, heading: string, text: string}>
     */
    private function sections(string $markdown): array
    {
        $sections = [['name' => null, 'heading' => '', 'level' => 0, 'lines' => []]];

        foreach (LinearText::lines($markdown) as [$line, $isCode]) {
            $current = array_key_last($sections);

            if (! $isCode && preg_match('/^ {0,3}(#{1,6})\s+(.+?)[\s#]*$/', $line, $match) === 1) {
                $name = Str::lower(Str::squish(trim($match[2], " \t*:")));
                $level = strlen($match[1]);

                if (isset(self::PARTS[$name]) || in_array($name, self::SECTIONS, true)) {
                    $sections[] = ['name' => $name, 'heading' => trim($line), 'level' => $level, 'lines' => []];

                    continue;
                }

                if ($sections[$current]['name'] !== null && $level <= $sections[$current]['level']) {
                    $sections[] = ['name' => null, 'heading' => '', 'level' => $level, 'lines' => [$line]];

                    continue;
                }
            }

            $sections[$current]['lines'][] = $line;
        }

        return array_map(fn (array $section): array => [
            'name' => $section['name'], 'heading' => $section['heading'], 'text' => trim(implode("\n", $section['lines'])),
        ], $sections);
    }

    /**
     * The rows of a table that has a column named Issue, and the text around it.
     *
     * @param  list<string>  $names  What the other column may be called.
     * @param  list<array{issue: string, text: string}>  $rows  Those of an earlier table, to add to.
     * @return array{list<array{issue: string, text: string}>, string}
     */
    private function table(string $text, array $names, array $rows): array
    {
        $columns = null;
        $around = [];

        foreach (explode("\n", $text) as $line) {
            if (! str_starts_with(trim($line), '|')) {
                $around[] = $line;

                continue;
            }

            $cells = array_map(
                fn (string $cell): string => Str::squish(str_replace(['\|', '<br>', '<br/>', '<br />'], ['|', ' ', ' ', ' '], $cell)),
                preg_split('/(?<!\\\\)\|/', preg_replace('/^\s*\||(?<!\\\\)\|\s*$/', '', $line) ?? '') ?: [],
            );

            if ($columns === null) {
                $columns = array_map(fn (string $cell): string => Str::lower(trim($cell, '* ')), $cells);
            } elseif (preg_match('/^[\s|:-]+$/', $line) !== 1) {
                $row = ['issue' => '', 'text' => ''];

                foreach ($cells as $index => $cell) {
                    $column = $columns[$index] ?? '';
                    $row = match (true) {
                        $column === 'issue' => [...$row, 'issue' => $cell],
                        in_array($column, $names, true) => [...$row, 'text' => $cell],
                        default => $row,
                    };
                }

                $rows[] = $row;
            }
        }

        return [$rows, trim(implode("\n", $around))];
    }

    /**
     * Read the settings, and return the lines that are not one.
     */
    private function readSettings(string $text): string
    {
        $rest = [];

        foreach (explode("\n", $text) as $line) {
            if (trim($line) === '') {
                continue;
            }

            $isSetting = preg_match('/^\s*(?:[*+-]\s+)?\**([^:*]+?)\**\s*:\**\s*(.*)$/', $line, $match) === 1;
            $field = $isSetting ? self::SETTINGS[Str::lower(trim($match[1]))] ?? null : null;
            $value = $isSetting ? trim(preg_replace('/^`([^`]*)`$/', '$1', trim($match[2])) ?? '') : '';

            if ($field === null) {
                $rest[] = $line;
            } elseif ($field === 'time_cap_hours' && $value !== '') {
                // An epic takes a time cap in whole hours, up to a week.
                preg_match('/^(\d{1,3})\s*(?:h|hrs?|hours?)?\.?$/i', $value, $hours) === 1 && $hours[1] >= 1 && $hours[1] <= 168
                    ? $this->fields[$field] = (int) $hours[1]
                    : $rest[] = $line;
            } elseif ($value !== '') {
                $this->fields[$field] = $value;
            }
        }

        return trim(implode("\n", $rest));
    }
}
