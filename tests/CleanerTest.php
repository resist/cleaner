<?php declare(strict_types=1);

use resist\Cleaner\Cleaner;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';

$cleaner = new Cleaner();

// Trimming and tag stripping: [input, allowed tags, expected]
$cases = [
    ['valid string', [], 'valid string'],
    [' trimmed ', [], 'trimmed'],
    ["\t\n trimmed \r\n", [], 'trimmed'],
    ['valid string', ['strong'], 'valid string'],
    ['valid <strong>string</strong>', ['strong'], 'valid <strong>string</strong>'],
    ['valid <strong>string</strong><i>invalid</i>', ['strong', 'em'], 'valid <strong>string</strong>invalid'],
    ['valid <strong>string</strong><i>invalid</i>', '<strong><em>', 'valid <strong>string</strong>invalid'],
    [' valid <span class="has-class">string</span> ', [], 'valid string'],
    [' valid <span class="has-class">string</span> ', ['span'], 'valid <span class="has-class">string</span>'],
    ['<script>alert("alert");</script>', [], 'alert("alert");'],
    ['<script><script>alert("alert");</script></script>', [], 'alert("alert");'],
    ['a <!-- comment --> b', [], 'a  b'],
    ['x < y', [], 'x < y'],
    ['ár <100 Ft', [], 'ár <100 Ft'],
    ['1<2 && 3>2', [], '1<2 && 3>2'],
    ['<3 <= 4 <<', [], '<3 <= 4 <<'],
    ['<<b>x</b>', ['b'], '<<b>x</b>'],
    ['<<script>x</script>', [], '<x'],
    ['a<b és c', [], 'a'],
    ["a\x01<1", [], 'a<1'],
    ["line1\nline2\ttab", [], "line1\nline2\ttab"],
    ['árvíztűrő tükörfúrógép', [], 'árvíztűrő tükörfúrógép'],
];
foreach ($cases as [$input, $allowedTags, $expected]) {
    Assert::same($expected, $cleaner->clean($input, $allowedTags), json_encode($input, JSON_THROW_ON_ERROR));
}

// Numeric input
Assert::same('42', $cleaner->clean(42));
Assert::same('1.5', $cleaner->clean(1.5));
Assert::same('1', $cleaner->clean(1.0));

// Control and invisible characters
Assert::same('abc', $cleaner->clean("a\x00b\x1Fc"));
Assert::same('', $cleaner->clean("<scr\x00ipt>"), 'control chars are removed before tag stripping');
Assert::same('ab', $cleaner->clean("a\x7Fb"), 'DEL');
Assert::same('ab', $cleaner->clean("a\u{0085}b"), 'C1 control');
Assert::same('abcdef', $cleaner->clean("a\u{200B}b\u{200D}c\u{2060}d\u{FEFF}e\u{202E}f"), 'zero-width, word joiner, BOM, bidi override');
Assert::same('ab', $cleaner->clean("a\u{2066}b\u{2069}"), 'bidi isolates');
Assert::same("a\u{00A0}b", $cleaner->clean("a\u{00A0}b"), 'NBSP is kept');
Assert::same('ab', $cleaner->clean("a\u{00AD}b"), 'soft hyphen');
Assert::same('ab', $cleaner->clean("a\u{E0001}\u{E0041}\u{E007F}b"), 'Unicode tag characters');

// Unicode whitespace is trimmed, but kept inside the text
Assert::same("a\u{00A0}b", $cleaner->clean("\u{00A0} \u{2009}a\u{00A0}b\u{3000}\n\u{00A0}"));
Assert::same('a', $cleaner->clean("\u{00A0}<b>\u{00A0}a </b>\u{00A0}"), 'trimmed after tag stripping');
Assert::same('a', $cleaner->clean("\u{00A0}a\u{00A0}", [], true));
Assert::same('', $cleaner->clean("\u{00A0}\u{00A0}"));
$longText = 'a' . str_repeat(' ', 1_000_000) . 'b';
Assert::same($longText, $cleaner->clean($longText . ' '), 'long inner whitespace is not lost');

// Invalid UTF-8 is replaced with U+FFFD instead of being lost
Assert::same("ab\u{FFFD}", $cleaner->clean("ab\xC3"));
Assert::same("ab\u{FFFD}", $cleaner->clean("ab\xC3", [], true));
Assert::same("<b>a\u{FFFD}</b> &amp;", $cleaner->clean("<b>a\xFF</b> &amp;", ['b']), 'scrubbing does not alter entities');

// Special char encoding
Assert::same(
    '&lt;b&gt;bold&lt;/b&gt; &amp; &quot;q&quot; &apos;s&apos;',
    $cleaner->clean(' <b>bold</b> & "q" \'s\' ', [], true),
);
Assert::same('', $cleaner->clean("\x00 ", [], true));

Assert::exception(static fn() => $cleaner->clean('x', ['b'], true), InvalidArgumentException::class);
Assert::exception(static fn() => $cleaner->clean('x', '<b>', true), InvalidArgumentException::class);

// Known limitation: allowed tags keep their attributes (not XSS safe)
Assert::same(
    '<a href="javascript:x()" onclick="y()">l</a>',
    $cleaner->clean('<a href="javascript:x()" onclick="y()">l</a>', ['a']),
);

// Tag list constants: array and string variants must match
$toString = static fn(string ...$tags): string => '<' . implode('><', $tags) . '>';
Assert::same(Cleaner::MARKDOWN_TAGS_INLINE_STRING, $toString(...Cleaner::MARKDOWN_TAGS_INLINE));
Assert::same(Cleaner::MARKDOWN_TAGS_BLOCK_STRING, $toString(...Cleaner::MARKDOWN_TAGS_BLOCK));
Assert::same('<p><em>a</em></p>b', $cleaner->clean('<p><em>a</em></p><span>b</span>', Cleaner::MARKDOWN_TAGS_BLOCK));
Assert::same('<em>a</em>b', $cleaner->clean('<p><em>a</em></p>b', Cleaner::MARKDOWN_TAGS_INLINE_STRING));
