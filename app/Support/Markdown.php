<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Node\StringContainerHelper;
use League\CommonMark\Parser\MarkdownParser;

class Markdown
{
    /**
     * Render untrusted Markdown. Raw HTML is shown as text, links with unsafe
     * schemes lose their address, and nesting is capped.
     */
    public static function render(?string $markdown): HtmlString
    {
        return new HtmlString(Str::markdown($markdown ?? '', [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 50,
            // A wide table scrolls in a box of its own, by keyboard too.
            'table' => ['wrap' => ['enabled' => true, 'tag' => 'div', 'attributes' => [
                'class' => 'table-box', 'tabindex' => '0', 'role' => 'region', 'aria-label' => __('Table'),
            ]]],
        ]));
    }

    /**
     * Which of these headings a text does not have, at any level. Case, and a
     * colon at the end, make no difference.
     *
     * @param  array<int, string>  $wanted
     * @return list<string>
     */
    public static function missingHeadings(?string $markdown, array $wanted): array
    {
        $environment = new Environment(['max_nesting_level' => 50]);
        $environment->addExtension(new CommonMarkCoreExtension);
        $found = [];

        foreach ((new MarkdownParser($environment))->parse($markdown ?? '')->iterator() as $node) {
            if ($node instanceof Heading) {
                $found[] = self::comparable(StringContainerHelper::getChildText($node));
            }
        }

        return array_values(array_filter($wanted, fn (string $heading): bool => ! in_array(self::comparable($heading), $found, true)));
    }

    private static function comparable(string $heading): string
    {
        return Str::lower(Str::squish(rtrim(trim($heading), ':')));
    }
}
