<?php

namespace App\Mcp;

use Illuminate\Support\Arr;

/**
 * A tool call's arguments, checked against the tool's own schema, so a
 * misspelled or mistyped argument is refused rather than ignored.
 */
class Input
{
    /**
     * @param  array<string, mixed>  $arguments
     */
    private function __construct(private array $arguments) {}

    /**
     * @param  array<string, mixed>  $arguments
     * @param  array<string, mixed>  $schema  the tool's input schema, as JSON Schema
     */
    public static function check(array $arguments, array $schema): self
    {
        /** @var array<string, array<string, mixed>> $properties */
        $properties = $schema['properties'] ?? [];
        $unknown = array_diff(array_keys($arguments), array_keys($properties));

        if ($unknown !== []) {
            throw new Refusal(sprintf('Unknown argument: %s. This tool takes: %s.',
                implode(', ', $unknown), implode(', ', array_keys($properties)) ?: 'nothing'));
        }

        $checked = [];

        foreach ($arguments as $name => $value) {
            $types = Arr::wrap($properties[$name]['type'] ?? []);

            // An optional argument sent as null was meant to be left out, unless null has a meaning.
            if ($value === null && ! in_array('null', $types, true)) {
                continue;
            }

            self::checkValue($name, $value, $properties[$name]);
            $checked[$name] = $value;
        }

        $missing = array_diff(Arr::wrap($schema['required'] ?? []), array_keys($checked));

        if ($missing !== []) {
            throw new Refusal(sprintf('Missing argument: %s.', implode(', ', $missing)));
        }

        return new self($checked);
    }

    public function has(string $name): bool
    {
        return array_key_exists($name, $this->arguments);
    }

    public function string(string $name): string
    {
        return $this->optionalString($name) ?? '';
    }

    public function optionalString(string $name): ?string
    {
        $value = $this->arguments[$name] ?? null;

        return is_string($value) ? $value : null;
    }

    public function integer(string $name, int $default = 0): int
    {
        $value = $this->arguments[$name] ?? null;

        return is_int($value) ? $value : $default;
    }

    public function boolean(string $name): bool
    {
        return ($this->arguments[$name] ?? null) === true;
    }

    /**
     * @return list<string>
     */
    public function strings(string $name): array
    {
        return array_values(array_filter(Arr::wrap($this->arguments[$name] ?? []), is_string(...)));
    }

    /**
     * New names by public ID, from a list of objects with an id and a name.
     *
     * @return array<string, string>
     */
    public function renames(string $name): array
    {
        /** @var list<array{id: string, name: string}> $items */
        $items = $this->arguments[$name] ?? [];

        return array_column($items, 'name', 'id');
    }

    /**
     * The fields given in an object, or none.
     *
     * @return array<string, mixed>
     */
    public function object(string $name): array
    {
        /** @var array<string, mixed> $fields */
        $fields = Arr::wrap($this->arguments[$name] ?? []);

        return $fields;
    }

    /**
     * A list of objects, each with only the fields it was given.
     *
     * @return list<array<string, mixed>>
     */
    public function objects(string $name): array
    {
        /** @var list<array<string, mixed>> $items */
        $items = Arr::wrap($this->arguments[$name] ?? []);

        return $items;
    }

    /**
     * The given arguments, leaving out those that were not sent.
     *
     * @return array<string, mixed>
     */
    public function only(string ...$names): array
    {
        return Arr::only($this->arguments, $names);
    }

    /**
     * @param  array<string, mixed>  $schema
     */
    private static function checkValue(string $name, mixed $value, array $schema): void
    {
        $types = Arr::wrap($schema['type'] ?? []);
        $type = match (true) {
            is_string($value) => 'string',
            is_int($value) => 'integer',
            is_bool($value) => 'boolean',
            is_array($value) && array_is_list($value) && in_array('array', $types, true) => 'array',
            is_array($value) => 'object',
            $value === null => 'null',
            default => 'number',
        };

        if (! in_array($type, $types, true)) {
            throw new Refusal(sprintf('%s must be of type %s.', $name, implode(' or ', $types)));
        }

        $allowed = $schema['enum'] ?? null;

        if (is_array($allowed) && ! in_array($value, $allowed, true)) {
            throw new Refusal(sprintf('%s must be one of: %s.', $name, implode(', ', $allowed)));
        }

        if ($type === 'array' && is_array($schema['items'] ?? null)) {
            foreach ((array) $value as $item) {
                self::checkValue("Each item in {$name}", $item, $schema['items']);
            }
        }

        if ($type === 'object') {
            self::check((array) $value, $schema);
        }
    }
}
