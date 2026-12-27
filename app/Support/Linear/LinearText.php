<?php

namespace App\Support\Linear;

/**
 * Reads Linear's Markdown, which differs from Projectile's in how it links to
 * issues and marks a section that can be collapsed.
 */
class LinearText
{
    private const string CODE = '(?:^[ \t]*(`{3,}|~{3,})[^\n]*\n[\s\S]*?(?:^[ \t]*\1[`~]*[ \t]*$|\z)|`[^`\n]+`)(*SKIP)(*FAIL)';

    private const string ISSUE_URL = 'https?:\/\/linear\.app\/[^\/\s]+\/issue\/(?<id>[A-Za-z][A-Za-z0-9]*-\d+)(?:\/[\w%-]*)?(?:\?[\w=&%-]*)?(?:#[\w-]*)?';

    /**
     * Turn links to issues into their identifiers. Code is left as it is.
     */
    public static function plain(?string $markdown): string
    {
        $url = self::ISSUE_URL;
        $patterns = [
            '<issue\b[^>]*\blabel="(?<id>[^"]+)"[^>]*\/>',
            '<issue\b[^>]*>\s*(?<id>[A-Za-z][A-Za-z0-9]*-\d+)[^<]*<\/issue>',
            '(?<!!)\[(?:[^\[\]]|\[[^\[\]]*\])*\]\(\s*<?'.$url.'>?(?:\s+"[^"]*")?\s*\)',
            "<{$url}>",
            $url,
        ];

        foreach ($patterns as $pattern) {
            $markdown = preg_replace_callback(
                '/'.self::CODE.'|'.$pattern.'/m',
                fn (array $match): string => strtoupper($match['id']),
                $markdown ?? '',
            );
        }

        return $markdown ?? '';
    }

    /**
     * Take the collapsible “Agent notes” out of a description.
     *
     * @return array{0: string, 1: string} The rest of the description, and the notes without their markers.
     */
    public static function splitAgentNotes(string $markdown): array
    {
        $rest = [];
        $notes = [];
        $marker = null;
        $depth = 0;

        foreach (self::lines($markdown) as [$line, $isCode]) {
            if ($marker === null) {
                if (! $isCode && preg_match('/^(\+\+\+|>>>)\s*[#*\s]*Agent notes[*:\s]*$/i', $line, $match) === 1) {
                    [$marker, $depth] = [$match[1], 1];
                } else {
                    $rest[] = $line;
                }

                continue;
            }

            if (! $isCode && str_starts_with($line, $marker)) {
                $depth += trim($line) === $marker ? -1 : 1;

                if ($depth === 0) {
                    $marker = null;
                    $notes[] = '';

                    continue;
                }
            }

            $notes[] = $line;
        }

        return [self::tidy($rest), self::tidy($notes)];
    }

    /**
     * Each line, and whether it is inside a block of code.
     *
     * @return list<array{0: string, 1: bool}>
     */
    public static function lines(string $markdown): array
    {
        $lines = [];
        $fence = null;

        foreach (preg_split('/\R/u', $markdown) ?: [] as $line) {
            $isFence = preg_match('/^\s*(`{3,}|~{3,})(.*)$/', $line, $match) === 1;
            $lines[] = [$line, $fence !== null || $isFence];

            if ($fence === null && $isFence) {
                $fence = $match[1];
            } elseif ($fence !== null && $isFence && str_starts_with($match[1], $fence) && trim($match[2]) === '') {
                $fence = null;
            }
        }

        return $lines;
    }

    public static function hasUpload(?string $markdown): bool
    {
        return str_contains($markdown ?? '', 'uploads.linear.app');
    }

    /**
     * The identifiers a text names, with a range such as “CB-53 to CB-60”
     * written out.
     *
     * @return array<string, bool> Whether each is written in the text itself, by identifier.
     */
    public static function identifiers(string $text): array
    {
        preg_match_all('/\b([A-Z][A-Z0-9]*)-(\d+)\b(?:\s*(?:to|through|–|—|-)\s*\1-(\d+)\b)?/', $text, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
        $found = [];

        foreach ($matches as [, $prefix, $first, $last]) {
            $last ??= $first;

            foreach ((int) $last - (int) $first > 1000 ? [$first, $last] : range((int) $first, (int) $last) as $number) {
                $found["{$prefix}-{$number}"] = in_array((string) $number, [$first, $last], true);
            }
        }

        return $found;
    }

    /**
     * @param  list<string>  $lines
     */
    private static function tidy(array $lines): string
    {
        return rtrim(preg_replace('/\A(?:[ \t]*\n)+/', '', implode("\n", $lines)) ?? '');
    }
}
