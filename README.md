# Cleaner

<img src="https://structure.hu/img/resist.png" alt="" align="left" height="70">

__Plain PHP string sanitizer__  
[github.com/resist/cleaner](https://github.com/resist/cleaner/)  
© resist

---

[![Tests](https://github.com/resist/cleaner/actions/workflows/tests.yml/badge.svg)](https://github.com/resist/cleaner/actions/workflows/tests.yml)
[![PHPStan](https://github.com/resist/cleaner/actions/workflows/phpstan.yml/badge.svg)](https://github.com/resist/cleaner/actions/workflows/phpstan.yml)

---

Trims, strips tags, and removes control and invisible characters from a string.
Optionally encodes HTML special characters.

> Use [Symfony HTML sanitizer](https://symfony.com/doc/current/html_sanitizer.html) if possible.

## Install

```shell
composer require resist/cleaner
```

Requires PHP 8.5+, no extensions.

## Usage

```php
use resist\Cleaner\Cleaner;

$cleaner = new Cleaner();

$cleaner->clean('  Hello <b>World</b>! ');                       // 'Hello World!'
$cleaner->clean('Hello <b>World</b><i>!</i>', ['b']);            // 'Hello <b>World</b>!'
$cleaner->clean('Hello <b>World</b><i>!</i>', '<b>');            // 'Hello <b>World</b>!'
$cleaner->clean('<b>Tom & Jerry</b>', encodeSpecialChars: true); // '&lt;b&gt;Tom &amp; Jerry&lt;/b&gt;'
$cleaner->clean(42);                                             // '42'
```

```php
clean(string|int|float $input, array|string $allowedTags = [], bool $encodeSpecialChars = false): string
```

- `$allowedTags`: tag names without `<` and `>` (`['b', 'i']`), or a `strip_tags()` style string (`'<b><i>'`).
- `$encodeSpecialChars`: applies `htmlspecialchars()` (`ENT_QUOTES | ENT_HTML5`). It cannot be combined
  with allowed tags: doing so throws `InvalidArgumentException`.

### Processing steps

1. Invalid UTF-8 byte sequences are replaced with `U+FFFD` (`�`), so the rest of the string is not lost.
2. Removes control and invisible characters: ASCII controls (except tab, LF and CR), DEL, C1 controls,
   soft hyphen (`U+00AD`), zero-width characters (`U+200B`–`U+200F`, `U+2060`), bidirectional overrides
   and isolates, BOM, and Unicode tag characters (`U+E0000`–`U+E007F`).
3. Encodes special characters, if `$encodeSpecialChars` is set.
4. Strips tags (except the allowed ones) with `strip_tags()`. A `<` that cannot open a tag in HTML
   (not followed by a letter, `/`, `!` or `?`) is kept: `'price <100 Ft'` and `'1<2'` stay intact.
5. Trims whitespace, including Unicode spaces (e.g. no-break space). Spaces inside the text are kept.

### Tag list constants

| Constant                                                     | Tags                                                                                                  |
|--------------------------------------------------------------|-------------------------------------------------------------------------------------------------------|
| `MARKDOWN_TAGS_INLINE`, `MARKDOWN_TAGS_INLINE_STRING`        | `i em b strong a code`                                                                                |
| `MARKDOWN_TAGS_BLOCK`, `MARKDOWN_TAGS_BLOCK_STRING`          | inline tags + `ul li p ol h1`–`h6` `hr img figure svg blockquote`                                     |

## Limitations

- **Not XSS safe when any tag is allowed.** Attributes of allowed tags are kept as-is, so
  `<a href="javascript:…" onclick="…">` or `<svg onload="…">` pass through unchanged.
  Only use allowed tags with trusted input, or use a real HTML sanitizer.
- A `<` directly followed by a letter is treated as a tag start, even in plain text, and everything after it
  is removed: `'a<b and c'` becomes `'a'`. Browsers parse it the same way, so put a space after `<` in text.

- Compound emojis built with zero-width joiners or tag characters (e.g. family, flag of England) fall apart.

## Tests

```shell
composer test
composer phpstan
```
