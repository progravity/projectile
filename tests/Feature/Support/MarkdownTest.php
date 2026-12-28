<?php

use App\Support\Markdown;

it('renders Markdown', function () {
    expect(Markdown::render("# Title\n\n- **one**\n\n| a |\n|---|\n| b |")->toHtml())
        ->toContain('<h1>Title</h1>', '<li><strong>one</strong></li>', '<td>b</td>');
});

it('puts a table in a box of its own that scrolls', function () {
    expect(Markdown::render("| a |\n|---|\n| b |")->toHtml())->toMatch('/<div[^>]* class="table-box"[^>]*><table>/');
});

it('shows raw HTML as text', function (string $html) {
    expect(Markdown::render($html)->toHtml())->not->toContain($html)->toContain('&lt;');
})->with([
    'a script block' => '<script>alert(1)</script>',
    'an inline handler' => 'Hi <img src=x onerror=alert(1)>',
    'an iframe' => '<iframe src="https://example.com"></iframe>',
]);

it('drops addresses that could run code', function (string $markdown) {
    expect(Markdown::render($markdown)->toHtml())->not->toContain('javascript:', 'data:text');
})->with([
    'a link' => '[x](javascript:alert(1))',
    'a mixed case link' => '[x](JaVaScRiPt:alert(1))',
    'an autolink' => '<javascript:alert(1)>',
    'an image' => '![x](data:text/html;base64,PHNjcmlwdD4=)',
]);

it('cannot be broken out of through an attribute', function () {
    expect(Markdown::render('[x](https://example.com "a\" onmouseover=\"alert(1)")')->toHtml())
        ->not->toContain('" onmouseover="');
});
