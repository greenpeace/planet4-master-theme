<?php

declare(strict_types=1);

namespace P4\MasterTheme\Blocks;

use WP_HTML_Tag_Processor;

/**
 * Wrap the content of a pattern list item in a link.
 * The new proposed change should be <ul><li><a>...<h3>.
 */
class PatternList
{
    public const LINK_CLASS = 'pattern-list-link';

    /**
     * Register the hooks.
     */
    public static function register_hooks(): void
    {
        add_filter('render_block', [self::class, 'render'], 10, 2);
    }

    /**
     * Wrap the content of the marked list items in the link of their title.
     *
     * @param string $html The block content.
     * @param array $block The block data.
     * @return string The block content.
     */
    public static function render(string $html, array $block): string
    {
        $classes = preg_split('/\s+/', trim((string) ($block['attrs']['className'] ?? '')));

        if (!in_array(self::LINK_CLASS, $classes, true)) {
            return $html;
        }

        $link = self::get_link($html);

        if ($link === null) {
            return $html;
        }

        // Make sure to not include inner links because of a11y
        $html = preg_replace('/<a\b[^>]*>|<\/a>/i', '', $html) ?? $html;

        $link_classes = 'd-flex align-items-center text-decoration-none';
        $open_link = '<a href="' . esc_url($link) . '" class="' . $link_classes . '">';
        $html = preg_replace_callback('/^\s*<li\b[^>]*>/i', fn ($match) => $match[0] . $open_link, $html, 1) ?? $html;

        return preg_replace('/(<\/li>\s*)$/i', '</a>$1', $html, 1) ?? $html;
    }

    /**
     * Get the set link of the title.
     *
     * @param string $html The block content.
     * @return string|null The link URL, null if there is no link.
     */
    private static function get_link(string $html): ?string
    {
        $sources = preg_match('/<h[1-6]\b.*?<\/h[1-6]>/is', $html, $heading) ? [$heading[0], $html] : [$html];

        foreach ($sources as $source) {
            $processor = new WP_HTML_Tag_Processor($source);

            while ($processor->next_tag('a')) {
                $href = $processor->get_attribute('href');

                if (is_string($href) && trim($href) !== '') {
                    return $href;
                }
            }
        }

        return null;
    }
}
