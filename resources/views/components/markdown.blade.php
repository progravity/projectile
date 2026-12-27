@props(['text' => null])

<div {{ $attributes->class('markdown') }}>{{ App\Support\Markdown::render($text) }}</div>
