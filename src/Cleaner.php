<?php declare(strict_types=1);
/**
 * Cleaner
 * (c) 2021-2025 resist
 */

namespace resist\Cleaner;

use InvalidArgumentException;

/**
 * Plain string sanitizer
 */
class Cleaner
{
    public const MARKDOWN_TAGS_INLINE = ['i', 'em', 'b', 'strong', 'a', 'code'];
    public const MARKDOWN_TAGS_INLINE_STRING = '<i><em><b><strong><a><code>';
    public const MARKDOWN_TAGS_BLOCK = ['i', 'em', 'b', 'strong', 'a', 'code', 'ul', 'li', 'p', 'ol', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'img', 'figure', 'svg', 'blockquote'];
    public const MARKDOWN_TAGS_BLOCK_STRING = '<i><em><b><strong><a><code><ul><li><p><ol><h1><h2><h3><h4><h5><h6><hr><img><figure><svg><blockquote>';

    /**
     * Trims, strips tags, and removes non-printable characters. Encodes special characters if required.
     * @param string[] $enabledTags List of tag names without < and >
     * @param bool $encodeSpecialChars Enables htmlspecialchars() on input string
     * @see Use Symfony's html-sanitizer if possible
     */
    public function clean(string|int|float $string, array $enabledTags = [], bool $encodeSpecialChars = false): string
    {
        $tagList = '';
        if (!empty($enabledTags)) {
            $tagList = '<' . implode('><', $enabledTags) . '>';
        }

        if ($encodeSpecialChars) {
            if (!empty($enabledTags)) {
                throw new InvalidArgumentException('Cleaning with enabled tags and special char encoding is not supported.');
            }

            $string = htmlspecialchars((string)$string, ENT_QUOTES|ENT_HTML5);
        }

        return trim(strip_tags(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/','',(string)$string), $tagList));
    }
}
