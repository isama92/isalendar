<?php

use App\Concerns\SanitizesHtml;

pest()->use(SanitizesHtml::class)->group('concerns');

it('removes unsafe markup', function (string $html, string $expected): void {
    expect(test()->sanitizeHtml($html))->toBe($expected);
})->with([
    'event handler on an allowed tag' => ['<p onclick="alert(1)">Hi</p>', '<p>Hi</p>'],
    'inline style on an allowed tag' => ['<p style="position:fixed">Hi</p>', '<p>Hi</p>'],
    'script with its content' => ['<p>Hi</p><script>alert(1)</script>', '<p>Hi</p>'],
    'style with its content' => ['<style>p{}</style><p>Hi</p>', '<p>Hi</p>'],
    'image with an event handler' => ['<p>Hi</p><img src="x" onerror="alert(1)">', '<p>Hi</p>'],
]);

it('removes link targets with an unsafe scheme', function (string $href): void {
    expect(test()->sanitizeHtml('<a href="'.$href.'">link</a>'))
        ->toBe('<a rel="noopener noreferrer nofollow">link</a>');
})->with([
    'javascript' => 'javascript:alert(1)',
    'mixed case' => 'JaVaScRiPt:alert(1)',
    'encoded tab' => 'jav&#x09;ascript:alert(1)',
    'data' => 'data:text/html,test',
]);

it('keeps the formatting the editor produces', function (string $html): void {
    expect(test()->sanitizeHtml($html))->toBe($html);
})->with([
    'inline formatting' => '<p><strong>a</strong><em>b</em><u>c</u><b>d</b><i>e</i></p>',
    'bullet list' => '<ul><li><p>a</p></li></ul>',
    'numbered list with a start' => '<ol start="3"><li><p>a</p></li></ol>',
    'web link' => '<a target="_blank" href="https://example.com/a" rel="noopener noreferrer nofollow">a</a>',
    'phone link' => '<a href="tel:31201234567" rel="noopener noreferrer nofollow">a</a>',
]);

it('keeps the text of tags that are not allowed', function (): void {
    expect(test()->sanitizeHtml('<div>Hello <span>world</span></div>'))->toBe('Hello world');
});

it('does not cut off long descriptions', function (): void {
    $html = '<p>'.str_repeat('a', 30_000).'</p>';

    expect(test()->sanitizeHtml($html))->toBe($html);
});

it('gives the same result when sanitized twice', function (): void {
    $once = test()->sanitizeHtml('<p>a < b & c@example.com</p>');

    expect(test()->sanitizeHtml($once))->toBe($once);
});

it('returns values that are not strings unchanged', function (mixed $value): void {
    expect(test()->sanitizeHtml($value))->toBe($value);
})->with([
    'null' => [null],
    'array' => [['<p>a</p>']],
]);
