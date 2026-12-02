<?php

namespace P4\MasterTheme\Migrations\Utils;

/**
 * Planet 4 patterns replacing Shortcake blocks, as parsed blocks.
 *
 * IMPORTANT!
 * The markup of each block must match its `save` function output, otherwise the editor marks the block as invalid.
 */
class ShortcakePatterns
{
    /**
     * Maximum number of columns in a Planet 4 Columns block.
     */
    private const COLUMNS_MAX = 4;

    /**
     * Highest column number used by the Mixed Content Row shortcode attributes, e.g. `title_titleandtext_11`.
     */
    private const MIXED_CONTENT_ROW_MAX_COLUMNS = 20;

    /**
     * Cover overlay color (theme palette slug) and opacity, so the text stays readable over the photo.
     */
    private const COVER_OVERLAY_COLOR = 'grey-900';
    private const COVER_DIM_RATIO = 50;
    private const COVER_CONTENT_SIZE = '1296px';

    /**
     * Mixed Content Row: Planet 4 Columns block(s), in a Cover block with the background photo, if any.
     *
     * The title goes to the first Columns block title, the subtitle and paragraph to its description.
     * A Columns block has up to 4 columns, so more columns are split evenly between several blocks.
     * Without columns, the title and text become a heading and a paragraph.
     *
     * @param array $attrs `title`, `subtitle`, `paragraph` and `image` (attachment ID).
     * @param array $shortcode_attrs The shortcode attributes, for the numbered columns, e.g. `title_titleandtext_1`.
     * @return array The parsed block.
     */
    public static function mixed_content_row(array $attrs, array $shortcode_attrs): array
    {
        $title = $attrs['title'] ?? '';
        $description = implode('<br />', array_filter([$attrs['subtitle'] ?? '', $attrs['paragraph'] ?? '']));
        $columns = self::mixed_content_row_columns($shortcode_attrs);

        $blocks = [];
        if (empty($columns)) {
            if ('' !== $title) {
                $blocks[] = self::block(Constants::BLOCK_HEADING, [], '<h2 class="wp-block-heading">' . $title . '</h2>');
            }
            if ('' !== $description) {
                $blocks[] = self::block(Constants::BLOCK_PARAGRAPH, [], '<p>' . $description . '</p>');
            }
        }

        foreach (self::split_evenly($columns, self::COLUMNS_MAX) as $index => $chunk) {
            $has_images = count(array_filter(array_column($chunk, 'attachment'))) === count($chunk);
            $columns_attrs = [
                'columns_block_style' => $has_images ? 'image' : 'no_image',
                'columns' => $chunk,
            ];
            if (0 === $index && '' !== $title) {
                $columns_attrs['columns_title'] = $title;
            }
            if (0 === $index && '' !== $description) {
                $columns_attrs['columns_description'] = $description;
            }
            // Dynamic block: rendered on the server, nothing saved in the content.
            $blocks[] = Functions::create_new_block(Constants::BLOCK_P4_COLUMNS, $columns_attrs);
        }

        $image_id = (int) ( $attrs['image'] ?? 0 );
        $image_url = $image_id ? wp_get_attachment_url($image_id) : false;
        if (!$image_url) {
            return count($blocks) === 1 ? $blocks[0] : self::group($blocks);
        }

        return self::cover($image_id, $image_url, $blocks);
    }

    /**
     * Mixed Content Row columns, as Planet 4 Columns block columns.
     * Shortcode attributes are named `{field}_{column type}_{number}`, e.g. `textblock_titleandtext_2`.
     *
     * @param array $shortcode_attrs The shortcode attributes.
     * @return array The columns.
     */
    private static function mixed_content_row_columns(array $shortcode_attrs): array
    {
        $columns = [];

        for ($i = 1; $i <= self::MIXED_CONTENT_ROW_MAX_COLUMNS; $i++) {
            $fields = [];
            $type = '';
            foreach ($shortcode_attrs as $name => $value) {
                if (!is_string($name) || !preg_match('/^([a-z]+)_([a-z]+)_' . $i . '$/', $name, $parts)) {
                    continue;
                }
                $fields[ $parts[1] ] = trim($value);
                $type = $parts[2];
            }

            $column = self::mixed_content_row_column($type, $fields);
            if (empty(array_filter($column))) {
                continue;
            }
            $columns[] = array_merge(
                ['title' => '', 'description' => '', 'attachment' => 0, 'cta_link' => '', 'cta_text' => ''],
                $column
            );
        }

        return $columns;
    }

    /**
     * One Mixed Content Row column, as a Planet 4 Columns block column.
     *
     * @param string $type The column type, e.g. `titleandtext`.
     * @param array  $fields The column fields, e.g. `title` and `textblock`.
     * @return array The column.
     */
    private static function mixed_content_row_column(string $type, array $fields): array
    {
        $text = ShortcakeMappings::line_breaks($fields['textblock'] ?? '');

        switch ($type) {
            case 'titleandtext':
                return ['title' => $fields['title'] ?? '', 'description' => $text];
            case 'twolinetitleandtext':
                return [
                    'title' => trim(( $fields['titlea'] ?? '' ) . ' ' . ( $fields['titleb'] ?? '' )),
                    'description' => $text,
                ];
            case 'textonly':
                return ['description' => $text];
            case 'animatenumber':
                return [
                    'title' => $fields['number'] ?? '',
                    'description' => ShortcakeMappings::line_breaks($fields['description'] ?? ''),
                ];
            case 'post':
                $post = get_post((int) ( $fields['post'] ?? 0 ));
                if (!$post || 'publish' !== $post->post_status) {
                    return [];
                }
                return [
                    'title' => get_the_title($post),
                    'description' => get_the_date('', $post),
                    'attachment' => (int) get_post_thumbnail_id($post),
                    'cta_link' => get_permalink($post),
                ];
            case 'tip':
                $tip = get_post((int) ( $fields['tip'] ?? 0 ));
                if (!$tip || 'publish' !== $tip->post_status) {
                    return [];
                }
                return [
                    'title' => get_the_title($tip),
                    'attachment' => attachment_url_to_postid((string) get_post_meta($tip->ID, 'p4-gpea_tip_icon', true)),
                ];
            default:
                return [];
        }
    }

    /**
     * Cover block with a background image, see core `cover/save.js`.
     *
     * @param int    $image_id The image attachment ID.
     * @param string $image_url The image URL.
     * @param array  $inner_blocks The inner blocks.
     * @return array The parsed block.
     */
    private static function cover(int $image_id, string $image_url, array $inner_blocks): array
    {
        $attrs = [
            'url' => $image_url,
            'id' => $image_id,
            'dimRatio' => self::COVER_DIM_RATIO,
            'overlayColor' => self::COVER_OVERLAY_COLOR,
            'align' => 'full',
            // Keep the content in the page container width (1320px - padding), the photo stays full width.
            'layout' => ['type' => 'constrained', 'contentSize' => self::COVER_CONTENT_SIZE],
        ];

        // `has-background-dim-{ratio}` is not added for the default ratio of 50.
        $dim_class = 50 === self::COVER_DIM_RATIO ? '' : ' has-background-dim-' . 10 * round(self::COVER_DIM_RATIO / 10);

        return self::block(
            Constants::BLOCK_COVER,
            $attrs,
            [
                '<div class="wp-block-cover alignfull">'
                    . '<img class="wp-block-cover__image-background wp-image-' . $image_id . '" alt="" src="'
                    . self::escape($image_url) . '" data-object-fit="cover"/>'
                    . '<span aria-hidden="true" class="wp-block-cover__background has-'
                    . self::COVER_OVERLAY_COLOR . '-background-color' . $dim_class . ' has-background-dim"></span>'
                    . '<div class="wp-block-cover__inner-container">',
                '</div></div>',
            ],
            $inner_blocks
        );
    }

    /**
     * Group block, to replace a shortcode with several blocks.
     *
     * @param array $inner_blocks The inner blocks.
     * @return array The parsed block.
     */
    private static function group(array $inner_blocks): array
    {
        return self::block(
            Constants::BLOCK_GROUP,
            [],
            ['<div class="wp-block-group">', '</div>'],
            $inner_blocks
        );
    }

    /**
     * Split a list in chunks of at most `$max` items, with sizes as even as possible, e.g. 6 => 3 + 3.
     *
     * @param array $items The items.
     * @param int   $max The maximum chunk size.
     * @return array[] The chunks.
     */
    private static function split_evenly(array $items, int $max): array
    {
        if (empty($items)) {
            return [];
        }

        $chunk_count = (int) ceil(count($items) / $max);
        $size = intdiv(count($items), $chunk_count);
        $bigger = count($items) % $chunk_count;

        $chunks = [];
        $offset = 0;
        for ($i = 0; $i < $chunk_count; $i++) {
            $length = $size + ( $i < $bigger ? 1 : 0 );
            $chunks[] = array_slice($items, $offset, $length);
            $offset += $length;
        }

        return $chunks;
    }

    /**
     * "Side image with text and CTA" pattern: a Media & Text block with a heading, a paragraph and a button.
     * See `assets/src/block-templates/side-image-with-text-and-cta/template.js`.
     *
     * @param array $attrs `title`, `paragraph`, `link_label`, `link_url`, and `images` (comma separated
     *                     attachment IDs, only the first one is used).
     * @return array The parsed block.
     */
    public static function side_image_with_text_and_cta(array $attrs): array
    {
        $inner_blocks = [];

        if (!empty($attrs['title'])) {
            $inner_blocks[] = self::block(
                Constants::BLOCK_HEADING,
                [],
                '<h2 class="wp-block-heading">' . $attrs['title'] . '</h2>'
            );
        }

        if (!empty($attrs['paragraph'])) {
            $inner_blocks[] = self::block(Constants::BLOCK_PARAGRAPH, [], '<p>' . $attrs['paragraph'] . '</p>');
        }

        if (!empty($attrs['link_label']) && !empty($attrs['link_url'])) {
            $button = self::block(
                Constants::BLOCK_SINGLE_BUTTON,
                [],
                '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="'
                    . self::escape($attrs['link_url']) . '">' . self::escape($attrs['link_label']) . '</a></div>'
            );
            $inner_blocks[] = self::block(
                Constants::BLOCK_BUTTONS,
                [],
                ['<div class="wp-block-buttons">', '</div>'],
                [$button]
            );
        }

        $media_text = self::block(
            Constants::BLOCK_MEDIA_TEXT,
            ...self::media_text_attrs_and_markup($attrs['images'] ?? ''),
            ...[$inner_blocks]
        );

        // The pattern block saves its inner blocks only.
        return self::block(Constants::BLOCK_TEMPLATE_SIDE_IMAGE_WITH_TEXT_AND_CTA, [], ['', ''], [$media_text]);
    }

    /**
     * Media & Text block attributes and markup around its inner blocks, see core `media-text/save.js`.
     *
     * @param string $images Comma separated attachment IDs, only the first one is used.
     * @return array The attributes, and the markup before and after the inner blocks.
     */
    private static function media_text_attrs_and_markup(string $images): array
    {
        $attrs = [];
        $media = '';

        $image_id = (int) explode(',', $images)[0];
        $image_url = $image_id ? wp_get_attachment_url($image_id) : false;

        if ($image_url) {
            $alt = (string) get_post_meta($image_id, '_wp_attachment_image_alt', true);
            $attrs = [
                'mediaId' => $image_id,
                'mediaType' => 'image',
            ];
            if ('' !== $alt) {
                $attrs['mediaAlt'] = $alt;
            }
            $media = '<img src="' . self::escape($image_url) . '" alt="' . self::escape($alt) . '"'
                . ' class="wp-image-' . $image_id . ' size-full"/>';
        }

        return [
            $attrs,
            [
                '<div class="wp-block-media-text is-stacked-on-mobile"><figure class="wp-block-media-text__media">'
                    . $media . '</figure><div class="wp-block-media-text__content">',
                '</div></div>',
            ],
        ];
    }

    /**
     * Create a parsed block.
     *
     * @param string          $name The block name.
     * @param array           $attrs The block attributes.
     * @param string|string[] $html The block markup, or the markup before and after its inner blocks.
     * @param array           $inner_blocks The inner blocks.
     * @return array The parsed block.
     */
    private static function block(string $name, array $attrs, $html, array $inner_blocks = []): array
    {
        if (is_string($html)) {
            return Functions::create_new_block($name, $attrs, [], $html, [$html]);
        }

        [$before, $after] = $html;
        $inner_content = array_merge([$before], array_fill(0, count($inner_blocks), null), [$after]);

        return Functions::create_new_block(
            $name,
            $attrs,
            $inner_blocks,
            $before . $after,
            array_values(array_filter($inner_content, fn ($chunk) => '' !== $chunk))
        );
    }

    /**
     * Escape a text or attribute value. Entities in the value are kept as text, like the editor does.
     *
     * @param string $value The value.
     */
    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8', true);
    }
}
