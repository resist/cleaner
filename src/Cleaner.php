<?php declare(strict_types=1);
/**
 * This file is part of the Cleaner package
 * https://github.com/resist/cleaner
 *
 * (c) 2026 resist | https://resist.hu
 */

namespace resist\Cleaner;

use InvalidArgumentException;

/**
 * Plain string sanitizer
 */
final class Cleaner
{
    public const MARKDOWN_TAGS_INLINE = ['i', 'em', 'b', 'strong', 'a', 'code'];
    public const MARKDOWN_TAGS_INLINE_STRING = '<i><em><b><strong><a><code>';
    public const MARKDOWN_TAGS_BLOCK = [
        ...self::MARKDOWN_TAGS_INLINE,
        'ul', 'li', 'p', 'ol', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'img', 'figure', 'svg', 'blockquote',
    ];
    public const MARKDOWN_TAGS_BLOCK_STRING = self::MARKDOWN_TAGS_INLINE_STRING
        . '<ul><li><p><ol><h1><h2><h3><h4><h5><h6><hr><img><figure><svg><blockquote>';

    /**
     * ASCII control characters except TAB, LF and CR; DEL; C1 controls;
     * soft hyphen; zero-width characters and bidirectional overrides/isolates; BOM;
     * Unicode tag characters (can smuggle hidden text, e.g. LLM prompt injection).
     */
    private const INVISIBLE_CHARS_PATTERN =
        '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\x{80}-\x{9F}\x{AD}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}\x{2066}-\x{2069}\x{FEFF}\x{E0000}-\x{E007F}]/u';

    /** Leading and trailing whitespace, including Unicode spaces (e.g. NBSP). The lookbehind keeps matching linear. */
    private const TRIM_PATTERN = '/^[\s\p{Z}]++|(?<![\s\p{Z}])[\s\p{Z}]++$/uD';

    private const LESS_THAN_PLACEHOLDER = "\x01";

    /**
     * Replaces invalid UTF-8 byte sequences with U+FFFD, trims, strips tags,
     * and removes control and invisible characters. Encodes special characters if required.
     *
     * WARNING: attributes of allowed tags are kept as-is (e.g. onclick, href="javascript:..."),
     * so the output is NOT safe against XSS when any tag is allowed.
     *
     * @param array<int, string>|string $allowedTags Tag names without < and > (e.g. ['b', 'i']), or a strip_tags() style string (e.g. '<b><i>')
     * @param bool $encodeSpecialChars Applies htmlspecialchars() to the input; cannot be combined with allowed tags
     * @throws InvalidArgumentException When both allowed tags and special char encoding are requested
     * @see https://symfony.com/doc/current/html_sanitizer.html Use Symfony HTML sanitizer if possible
     */
    public function clean(string|int|float $input, array|string $allowedTags = [], bool $encodeSpecialChars = false): string
    {
        if ($encodeSpecialChars && $allowedTags !== [] && $allowedTags !== '') {
            throw new InvalidArgumentException('Cleaning with allowed tags and special char encoding is not supported.');
        }

        $string = $this->scrubInvalidUtf8((string)$input);
        $string = (string)preg_replace(self::INVISIBLE_CHARS_PATTERN, '', $string);

        if ($encodeSpecialChars) {
            $string = htmlspecialchars($string, ENT_QUOTES | ENT_HTML5 | ENT_SUBSTITUTE);
        }

        return (string)preg_replace(self::TRIM_PATTERN, '', $this->stripTags($string, $allowedTags));
    }

    /**
     * strip_tags() treats "<" followed by any non-whitespace character as a tag start and drops the rest
     * of the string ("price <100" -> "price"). A "<" not followed by a letter, "/", "!" or "?" cannot open
     * a tag in HTML, so it is protected with a placeholder. The placeholder (\x01) cannot occur in the input,
     * as control characters are removed before this step.
     *
     * @param array<int, string>|string $allowedTags
     */
    private function stripTags(string $string, array|string $allowedTags): string
    {
        $string = (string)preg_replace('#<(?![a-zA-Z/!?])#', self::LESS_THAN_PLACEHOLDER, $string);

        return str_replace(self::LESS_THAN_PLACEHOLDER, '<', strip_tags($string, $allowedTags));
    }

    /**
     * Replaces invalid UTF-8 byte sequences with U+FFFD without requiring the mbstring extension:
     * htmlspecialchars() substitutes them, and the decode step restores the original characters exactly.
     */
    private function scrubInvalidUtf8(string $string): string
    {
        if (preg_match('//u', $string) === 1) {
            return $string;
        }

        return htmlspecialchars_decode(htmlspecialchars($string, ENT_NOQUOTES | ENT_SUBSTITUTE), ENT_NOQUOTES);
    }
}
