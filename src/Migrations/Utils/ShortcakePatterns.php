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
     * Most posts shown by the Big Carousel Manual Selection shortcake.
     */
    private const BIG_CAROUSEL_MAX_ITEMS = 8;

    /**
     * Highest milestone number of the Milestones shortcake.
     */
    private const MILESTONES_MAX = 35;

    /**
     * Shown after the date of an achieved milestone.
     */
    private const MILESTONE_ACHIEVED_TICK = '✓';

    /**
     * Class of the tick of an achieved milestone, for styling.
     */
    private const MILESTONE_ACHIEVED_CLASS = 'milestone-achieved';

    /**
     * Posts List layouts, see `POSTS_LISTS_LAYOUT_TYPES` in `assets/src/blocks/PostsList/index.js`.
     */
    private const POSTS_LIST_LAYOUTS = [
        'list' => ['type' => 'default', 'columnCount' => 3],
        'grid' => ['type' => 'grid', 'columnCount' => 4],
        'carousel' => ['type' => 'flex', 'columnCount' => 8],
    ];

    /**
     * Article Row: Posts List block in its Carousel layout, with the 8 latest posts of a tag.
     *
     * @param array $attrs `title` and `tag_ids` (comma separated post tag IDs).
     * @return array The parsed block.
     */
    public static function article_row(array $attrs): array
    {
        return self::posts_list('carousel', 8, $attrs['title'] ?? '', '', self::ids($attrs['tag_ids'] ?? ''));
    }

    /**
     * Articles List: Posts List block in its List layout, with the latest posts of some tags and post types.
     * The `simple_list` layout showed 6 posts, the other layouts 4 posts and a "Load more" button.
     *
     * @param array $attrs `layout`, `title`, `subtitle`, `tag_ids` (comma separated post tag IDs)
     *                     and `article_post_type` (comma separated "p4-page-type" term IDs).
     * @return array The parsed block.
     */
    public static function articles_list(array $attrs): array
    {
        return self::posts_list(
            'list',
            'simple_list' === ( $attrs['layout'] ?? '' ) ? 6 : 4,
            $attrs['title'] ?? '',
            self::escape($attrs['subtitle'] ?? ''),
            self::ids($attrs['tag_ids'] ?? ''),
            self::ids($attrs['article_post_type'] ?? '')
        );
    }

    /**
     * Big Carousel Manual Selection: Posts List block in its Carousel layout, with the selected posts
     * in their selected order (the "Manual override" of the Posts List block).
     *
     * The Posts List block only lists posts, so selected pages are left out of the selection.
     * When only pages were selected, they are kept so that the block lists nothing,
     * rather than the latest posts.
     *
     * @param array $attrs `title`, `subtitle`, `paragraph` and `carousel_item_ids` (comma separated post IDs).
     * @return array The parsed block.
     */
    public static function big_carousel_manual_selection(array $attrs): array
    {
        $ids = array_slice(self::ids($attrs['carousel_item_ids'] ?? ''), 0, self::BIG_CAROUSEL_MAX_ITEMS);
        $post_ids = array_values(array_filter(
            $ids,
            fn (int $id) => Constants::POST_TYPES_POST === get_post_type($id)
        ));
        $post_in = $post_ids ?: $ids;

        $description = implode('<br>', array_filter([
            wp_kses_post($attrs['subtitle'] ?? ''),
            wp_kses_post($attrs['paragraph'] ?? ''),
        ]));

        return self::posts_list(
            'carousel',
            count($post_in) ?: self::BIG_CAROUSEL_MAX_ITEMS,
            wp_kses_post($attrs['title'] ?? ''),
            $description,
            [],
            [],
            $post_in
        );
    }

    /**
     * Comma separated IDs to a list of integers.
     *
     * @param string $ids The IDs.
     * @return int[] The IDs.
     */
    private static function ids(string $ids): array
    {
        return array_values(array_filter(array_map('intval', explode(',', $ids))));
    }

    /**
     * Planet 4 Posts List block (a Query Loop variation), with the latest posts.
     * Same blocks as `getPostListBlockTemplate()` in `assets/src/blocks/PostsList/index.js`.
     *
     * @param string $layout One of `POSTS_LIST_LAYOUTS`.
     * @param int    $per_page Number of posts.
     * @param string $title The heading, "Related Posts" when empty.
     * @param string $description The description.
     * @param int[]  $tag_ids Post tag IDs to filter by.
     * @param int[]  $page_type_ids "p4-page-type" term IDs to filter by.
     * @param int[]  $post_in Post IDs to list in this order, instead of the latest posts ("Manual override").
     * @return array The parsed block.
     */
    private static function posts_list(
        string $layout,
        int $per_page,
        string $title,
        string $description = '',
        array $tag_ids = [],
        array $page_type_ids = [],
        array $post_in = []
    ): array {
        $title = '' !== $title ? $title : __('Related Posts', 'planet4-master-theme-backend');
        $news_page = (int) get_option('page_for_posts');

        $query = [
            'perPage' => $per_page,
            'pages' => 0,
            'offset' => 0,
            'postType' => Constants::POST_TYPES_POST,
            'order' => 'desc',
            'orderBy' => 'date',
            'author' => '',
            'search' => '',
            'exclude' => [],
            'sticky' => '',
            'inherit' => false,
            'postIn' => $post_in,
            'block_name' => Constants::BLOCK_POSTS_LIST,
        ];
        if (!empty($tag_ids)) {
            $query['taxQuery']['post_tag'] = $tag_ids;
        }
        if (!empty($page_type_ids)) {
            $query['taxQuery']['p4-page-type'] = $page_type_ids;
        }

        $see_all_link = Functions::create_new_block(
            Constants::BLOCK_NAV_LINK,
            $news_page ? [
                'label' => __('See all posts', 'planet4-master-theme'),
                'url' => get_permalink($news_page),
                'className' => 'see-all-link',
            ] : ['className' => 'd-none']
        );

        $header = self::block(
            Constants::BLOCK_GROUP,
            ['layout' => ['type' => 'flex', 'justifyContent' => 'space-between']],
            ['<div class="wp-block-group">', '</div>'],
            [
                self::block(
                    Constants::BLOCK_HEADING,
                    ['lock' => ['move' => true]],
                    '<h2 class="wp-block-heading">' . $title . '</h2>'
                ),
                $see_all_link,
            ]
        );

        $description_block = self::block(
            Constants::BLOCK_PARAGRAPH,
            [
                'placeholder' => __('Enter description', 'planet4-master-theme-backend'),
                'lock' => ['move' => true],
                'style' => ['spacing' => ['margin' => ['top' => '24px', 'bottom' => '32px']]],
            ],
            '<p style="margin-top:24px;margin-bottom:32px">' . $description . '</p>'
        );

        $no_results = self::block(
            Constants::BLOCK_QUERY_NO_RESULTS,
            [],
            ['', ''],
            [
                self::block(
                    Constants::BLOCK_PARAGRAPH,
                    [],
                    '<p>' . self::escape(__('No posts found. (This default text can be edited)', 'planet4-master-theme-backend')) . '</p>'
                ),
            ]
        );

        $post_template = self::block(
            Constants::BLOCK_POST_TEMPLATE,
            ['lock' => ['move' => true, 'remove' => true]],
            ['', ''],
            [
                self::block(
                    Constants::BLOCK_CORE_COLUMNS,
                    [],
                    ['<div class="wp-block-columns">', '</div>'],
                    [
                        Functions::create_new_block(Constants::BLOCK_FEAT_IMAGE, ['isLink' => true]),
                        self::block(
                            Constants::BLOCK_GROUP,
                            [],
                            ['<div class="wp-block-group">', '</div>'],
                            [
                                self::block(
                                    Constants::BLOCK_GROUP,
                                    ['layout' => ['type' => 'flex']],
                                    ['<div class="wp-block-group">', '</div>'],
                                    [
                                        Functions::create_new_block(
                                            Constants::P4_OTHER_BLOCKS['breadcrumb'],
                                            ['post_type' => 'posts']
                                        ),
                                        Functions::create_new_block(
                                            Constants::BLOCK_TERMS,
                                            ['term' => 'post_tag', 'separator' => ' ']
                                        ),
                                    ]
                                ),
                                Functions::create_new_block(Constants::BLOCK_TITLE, ['level' => 3, 'isLink' => true]),
                                Functions::create_new_block(Constants::BLOCK_EXCERPT),
                                self::block(
                                    Constants::BLOCK_GROUP,
                                    ['className' => 'posts-list-meta'],
                                    ['<div class="wp-block-group posts-list-meta">', '</div>'],
                                    [
                                        Functions::create_new_block(Constants::BLOCK_AUTHOR, ['isLink' => true]),
                                        Functions::create_new_block(
                                            Constants::BLOCK_DATE,
                                            [
                                                'metadata' => [
                                                    'bindings' => [
                                                        'datetime' => [
                                                            'source' => 'core/post-data',
                                                            'args' => ['field' => 'date'],
                                                        ],
                                                    ],
                                                ],
                                            ]
                                        ),
                                    ]
                                ),
                            ]
                        ),
                    ]
                ),
            ]
        );

        $carousel_buttons = self::block(
            Constants::BLOCK_BUTTONS,
            [
                'lock' => ['move' => true],
                'className' => 'carousel-controls',
                'layout' => [
                    'type' => 'flex',
                    'justifyContent' => 'space-between',
                    'orientation' => 'horizontal',
                    'flexWrap' => 'nowrap',
                ],
            ],
            ['<div class="wp-block-buttons carousel-controls">', '</div>'],
            [
                self::carousel_button('carousel-control-prev', __('Previous Carousel Slide', 'planet4-master-theme-backend')),
                self::carousel_button('carousel-control-next', __('Next Carousel Slide', 'planet4-master-theme-backend')),
            ]
        );

        return self::block(
            Constants::BLOCK_QUERY,
            [
                'queryId' => 0,
                'query' => $query,
                'namespace' => Constants::BLOCK_POSTS_LIST,
                'className' => 'posts-list p4-query-loop is-custom-layout-' . $layout,
                'layout' => self::POSTS_LIST_LAYOUTS[ $layout ],
            ],
            ['<div class="wp-block-query posts-list p4-query-loop is-custom-layout-' . $layout . '">', '</div>'],
            [$header, $description_block, $no_results, $post_template, $carousel_buttons, $see_all_link]
        );
    }

    /**
     * Posts List carousel button.
     *
     * @param string $classname The button class name.
     * @param string $text The button text.
     * @return array The parsed block.
     */
    private static function carousel_button(string $classname, string $text): array
    {
        return self::block(
            Constants::BLOCK_SINGLE_BUTTON,
            ['tagName' => 'button', 'className' => $classname],
            '<div class="wp-block-button ' . $classname . '"><button type="button" class="wp-block-button__link wp-element-button">'
                . self::escape($text) . '</button></div>'
        );
    }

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
     * Milestones: a Group with 2 columns, the title and paragraph in the first one,
     * and in the second one a Group of milestones, each one a Group with its date
     * (followed by a tick when achieved) and its paragraph.
     * Like the shortcake template, milestones without a paragraph are left out.
     *
     * @param array $attrs `title` and `paragraph`.
     * @param array $shortcode_attrs The shortcode attributes, with `date_milestone_N`,
     *                               `paragraph_milestone_N` and `achieved_milestone_N`.
     * @return array The parsed block.
     */
    public static function milestones(array $attrs, array $shortcode_attrs): array
    {
        $intro = [];
        if (!empty($attrs['title'])) {
            $intro[] = self::block(
                Constants::BLOCK_HEADING,
                [],
                '<h2 class="wp-block-heading">' . self::escape($attrs['title']) . '</h2>'
            );
        }
        if (!empty($attrs['paragraph'])) {
            $intro[] = self::paragraph(wp_kses_post($attrs['paragraph']));
        }

        $milestones = [];
        for ($i = 1; $i <= self::MILESTONES_MAX; $i++) {
            $text = trim($shortcode_attrs[ 'paragraph_milestone_' . $i ] ?? '');
            if ('' === $text) {
                continue;
            }
            $date = trim($shortcode_attrs[ 'date_milestone_' . $i ] ?? '');
            $achieved = 'true' === trim($shortcode_attrs[ 'achieved_milestone_' . $i ] ?? '');

            $date_html = implode(' ', array_filter([
                '' !== $date ? '<strong>' . self::escape($date) . '</strong>' : '',
                $achieved
                    ? '<span class="' . self::MILESTONE_ACHIEVED_CLASS . '">' . self::MILESTONE_ACHIEVED_TICK . '</span>'
                    : '',
            ]));

            $inner_blocks = [];
            if ('' !== $date_html) {
                $inner_blocks[] = self::paragraph($date_html);
            }
            $inner_blocks[] = self::paragraph(wp_kses_post($text));
            $milestones[] = self::group($inner_blocks);
        }

        $columns = [self::column($intro)];
        if (!empty($milestones)) {
            $columns[] = self::column([self::group($milestones)]);
        }

        return self::group([
            self::block(
                Constants::BLOCK_CORE_COLUMNS,
                [],
                ['<div class="wp-block-columns">', '</div>'],
                $columns
            ),
        ]);
    }

    /**
     * Column block.
     *
     * @param array $inner_blocks The inner blocks.
     * @return array The parsed block.
     */
    private static function column(array $inner_blocks): array
    {
        return self::block(
            Constants::BLOCK_SINGLE_COLUMN,
            [],
            ['<div class="wp-block-column">', '</div>'],
            $inner_blocks
        );
    }

    /**
     * Paragraph block.
     *
     * @param string $html The paragraph content, already escaped.
     * @return array The parsed block.
     */
    private static function paragraph(string $html): array
    {
        return self::block(Constants::BLOCK_PARAGRAPH, [], '<p>' . $html . '</p>');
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
