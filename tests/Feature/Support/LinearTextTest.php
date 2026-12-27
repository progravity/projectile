<?php

use App\Support\Linear\EpicDescription;
use App\Support\Linear\LinearText;

it('turns a link to an issue into its identifier', function (string $link) {
    expect(LinearText::plain("Before {$link}, after."))->toBe('Before CB-24, after.');
})->with([
    'a link' => '[CB-24](https://linear.app/progravity/issue/CB-24/stop-offering)',
    'a link with its own words' => '[the [old] offers](<https://linear.app/progravity/issue/CB-24/stop-offering>)',
    'a link to a comment' => '[here](https://linear.app/progravity/issue/CB-24/stop-offering#comment-1a2b)',
    'a bare address' => 'https://linear.app/progravity/issue/CB-24',
    'an address in brackets' => '<https://linear.app/progravity/issue/CB-24/stop-offering>',
    'a mention' => '<issue id="5df86ad5" label="CB-24" href="https://linear.app/progravity/issue/CB-24/stop-offering" />',
    'a mention around its identifier' => '<issue id="5df86ad5">CB-24</issue>',
]);

it('leaves other links and code alone', function (string $markdown) {
    expect(LinearText::plain($markdown))->toBe($markdown);
})->with([
    '[Epic template](<https://linear.app/progravity/document/epic-template-3e4d>)',
    '`https://linear.app/progravity/issue/CB-24/x`',
    "```\nhttps://linear.app/progravity/issue/CB-24/x\n```",
]);

it('takes the agent notes out of a description, without their markers', function (string $marker) {
    $markdown = "## Context\n\nWhy\n\n{$marker} Agent notes\n\n* One\n\n```\n{$marker}\n```\n\n{$marker} More\n\nInner\n\n{$marker}\n\n{$marker}\n\nAfter";

    expect(LinearText::splitAgentNotes($markdown))->toBe([
        "## Context\n\nWhy\n\n\nAfter",
        "* One\n\n```\n{$marker}\n```\n\n{$marker} More\n\nInner\n\n{$marker}",
    ]);
})->with(['+++', '>>>']);

it('leaves a description without agent notes as it is', function () {
    expect(LinearText::splitAgentNotes("> Agent notes\n\n    code"))->toBe(["> Agent notes\n\n    code", '']);
});

it('writes out a range of identifiers', function () {
    expect(LinearText::identifiers('CB-53 to CB-56, CB-9'))->toBe([
        'CB-53' => true, 'CB-54' => false, 'CB-55' => false, 'CB-56' => true, 'CB-9' => true,
    ]);
});

it('takes only a time cap in whole hours', function (string $written, ?int $hours) {
    $description = new EpicDescription("## Run settings\n\n* Time cap: {$written}");

    expect($description->fields['time_cap_hours'] ?? null)->toBe($hours)
        ->and($description->unused)->toBe($hours === null ? ["## Run settings\n\n* Time cap: {$written}"] : []);
})->with([['3 hours', 3], ['1 hour', 1], ['12', 12], ['1.5 hours', null], ['90 minutes', null], ['200 hours', null]]);
