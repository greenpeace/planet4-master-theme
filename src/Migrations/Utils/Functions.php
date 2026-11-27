<?php

namespace P4\MasterTheme\Migrations\Utils;

use WP_Block_Parser;
use WP_HTML_Tag_Processor;
use P4\MasterTheme\Blocks\PatternList;
use P4\MasterTheme\ReportSearch\BlockReportSearch\BlockSearch;
use P4\MasterTheme\ReportSearch\PatternReportSearch\PatternSearch;
use P4\MasterTheme\ReportSearch\BlockReportSearch\Query\Parameters as BlockParameters;
use P4\MasterTheme\ReportSearch\PatternReportSearch\Query\Parameters as PatternParameters;
use P4\MasterTheme\MigrationRecord;

/**
 * Utility functions for the migration scripts.
 */
class Functions
{
    /**
     * Isolate migration of post because of Sonar
     *
     * @param mixed $post - The post to be migrated.
     * @param WP_Block_Parser $parser - The block parser.
     * @param callable $check_callback - Callback function to check if block is valid for migration.
     * @param callable $transformation_callback - Callback function to transform a block.
     * @param MigrationRecord $record - The record to log the migration results.
     * phpcs:disable SlevomatCodingStandard.Functions.UnusedParameter -- interface implementation
     */
    private static function migrate_post(
        $post,
        WP_Block_Parser $parser,
        callable $check_callback,
        callable $transformation_callback,
        ?MigrationRecord $record = null,
    ): void {
        if (empty($post->post_content)) {
            return;
        }

        $current_post_id = $post->ID; // Store the current post ID

        echo 'Parsing post ', $current_post_id, "\n"; // phpcs:ignore

        // Parse the blocks from the post content.
        $blocks = $parser->parse($post->post_content);

        try {
            if (!is_array($blocks)) {
                throw new \Exception("Invalid block structure for post #" . $current_post_id);
            }

            // Process blocks recursively.
            $blocks = self::process_blocks_recursive(
                $blocks,
                $check_callback,
                $transformation_callback,
                $current_post_id
            );

            // Serialize the blocks content & suppress warnings for this specific line
            $new_content = @serialize_blocks($blocks);

            if ($post->post_content === $new_content) {
                return;
            }

            $post_update = array(
                'ID' => $current_post_id,
                'post_content' => $new_content,
            );

            // Update the post with the replaced blocks.
            $post_update_slashed = wp_slash($post_update);
            $result = wp_update_post($post_update_slashed, true);

            if (is_wp_error($result)) {
                throw new \Exception($result->get_error_message()); //NOSONAR
            }

            if ($result === 0) {
                throw new \Exception("Unknown error updating post #" . $current_post_id); //NOSONAR
            }

            echo "Migration successful\n";
        } catch (\Throwable $e) {
            echo "Migration failed for post ID: ", $post->ID, "\n";
            echo $e->getMessage(), "\n";

            if ($record) {
                $record->add_log(
                    "PID: " . $post->ID . " Error: " . $e->getMessage() . " - "
                );
            }
            return;
        }
    }

    /**
     * Execute a block or pattern migration.
     *
     * @param string $block_name - The name of the block to be migrated.
     * @param callable $check_callback - Callback function to check if block is valid for migration.
     * @param callable $transformation_callback - Callback function to transform a block.
     * @param MigrationRecord $record - The record to log the migration results.
     * phpcs:disable SlevomatCodingStandard.Functions.UnusedParameter -- interface implementation
     */
    public static function execute_migration(
        mixed $posts,
        string $block_name,
        callable $check_callback,
        callable $transformation_callback,
        ?MigrationRecord $record = null,
    ): void {
        // If there are no posts, abort.
        if (!$posts) {
            return;
        }

        try {
            echo $block_name . " migration in progress...\n"; // phpcs:ignore

            $parser = new WP_Block_Parser();

            // Set a global variable to skip the post title requirement.
            // This is necessary to avoid the "Title is a required field" error when updating posts
            // that do not have a title, which is common in migrations.
            $GLOBALS['p4_skip_require_post_title'] = true;

            foreach ($posts as $post) {
                self::migrate_post(
                    $post,
                    $parser,
                    $check_callback,
                    $transformation_callback,
                    $record,
                );
            }

            // Remove the global variable to skip the post title requirement.
            unset($GLOBALS['p4_skip_require_post_title']);
        } catch (\Throwable $e) {
            echo "Migration wasn't executed for block: ", $block_name ?? 'unknown', "\n";
            echo $e->getMessage(), "\n";

            if ($record) {
                $record->add_log(
                    "Block: " . $block_name ?? 'unknown' . " Error: " . $e->getMessage()
                );
            }
        }
    }
    // phpcs:enable SlevomatCodingStandard.Functions.UnusedParameter

    /**
     * Execute a block migration.
     *
     * @param string $block_name - The name of the block to be migrated.
     * @param callable $check_callback - Callback function to check if block is valid for migration.
     * @param callable $transformation_callback - Callback function to transform a block.
     * @param MigrationRecord $record - The record to log the migration results.
     * phpcs:disable SlevomatCodingStandard.Functions.UnusedParameter -- interface implementation
     */
    public static function execute_block_migration(
        string $block_name,
        callable $check_callback,
        callable $transformation_callback,
        ?MigrationRecord $record = null
    ): void {
        $posts = self::get_posts_using_specific_block(
            $block_name,
            Constants::ALL_POST_TYPES,
            Constants::POST_STATUS_LIST
        );

        self::execute_migration(
            $posts,
            $block_name,
            $check_callback,
            $transformation_callback,
            $record
        );
    }
    // phpcs:enable SlevomatCodingStandard.Functions.UnusedParameter

    /**
     * Execute a pattern migration.
     *
     * @param string $pattern_name - The name of the pattern to be migrated.
     * @param callable $check_callback - Callback function to check if pattern is valid for migration.
     * @param callable $transformation_callback - Callback function to transform a pattern.
     * @param MigrationRecord $record - The record to log the migration results.
     * phpcs:disable SlevomatCodingStandard.Functions.UnusedParameter -- interface implementation
     */
    public static function execute_pattern_migration(
        string $pattern_name,
        callable $check_callback,
        callable $transformation_callback,
        ?MigrationRecord $record = null
    ): void {
        $posts = self::get_posts_using_specific_pattern(
            $pattern_name,
            Constants::ALL_POST_TYPES,
            Constants::POST_STATUS_LIST
        );

        self::execute_migration(
            $posts,
            $pattern_name,
            $check_callback,
            $transformation_callback,
            $record
        );
    }
    // phpcs:enable SlevomatCodingStandard.Functions.UnusedParameter

    /**
     * Recursively process blocks and their inner blocks.
     *
     * @param string $block_name - The name of the block to be migrated.
     * @param callable $check_callback - Callback function to check if block is valid for migration.
     * @param callable $transformation_callback - Callback function to transform a block.
     * @param int $current_post_id - The current post ID.
     */
    private static function process_blocks_recursive(
        array $blocks,
        callable $check_callback,
        callable $transformation_callback,
        int $current_post_id = 0
    ): array {
        foreach ($blocks as &$block) {
            if ($check_callback($block)) {
                // The current post ID is needed to exclude it in Post list block.
                $block['attrs']['current_post_id'] = $current_post_id;

                $block = $transformation_callback($block);
            }

            // Check for innerBlocks and process recursively.
            if (empty($block['innerBlocks']) || !is_array($block['innerBlocks'])) {
                continue;
            }

            $block['innerBlocks'] = self::process_blocks_recursive(
                $block['innerBlocks'],
                $check_callback,
                $transformation_callback,
                $current_post_id
            );
        }

        // Unset the reference to avoid issues.
        unset($block);

        return $blocks;
    }

    /**
     * Get all the posts using a specific type of block.
     *
     * @param string $block_name - The name of the block to be searched.
     * @param array $post_types - The list of post types to look for.
     * @param array $post_status - The list of post status to look for.
     * @return mixed - The posts using a type of block or null if no posts are found.
     */
    public static function get_posts_using_specific_block(
        string $block_name,
        array $post_types,
        ?array $post_status = null
    ): mixed {
        $search = new BlockSearch();
        $params = ( new BlockParameters() )->with_name($block_name);

        if ($post_status) {
            $params = $params->with_post_status($post_status);
        }

        $post_ids = $search->get_posts($params);

        if (empty($post_ids)) {
            return null;
        }

        $args = [
            'include' => $post_ids,
            'post_type' => $post_types,
        ];

        if ($post_status) {
            $args['post_status'] = 'any';
        }

        $posts = get_posts($args) ?? [];

        if (empty($posts)) {
            return null;
        }

        return $posts;
    }

    public static function get_posts_using_specific_pattern(
        string $pattern_name,
        array $post_types,
        ?array $post_status = null
    ): mixed {
        $search = new PatternSearch();
        $params = ( new PatternParameters() )->with_name([$pattern_name]);

        $post_ids = $search->get_posts($params, ['use_templates' => false], $pattern_name) ?? [];

        if (empty($post_ids)) {
            return null;
        }

        $args = ['include' => $post_ids, 'post_type' => $post_types];
        if ($post_status) {
            $args['post_status'] = 'any';
        }

        return get_posts($args) ?? [];
    }

    /**
     * Generate the code for the block attributes "innerHtml" and "innerContent".
     *
     * IMPORTANT!
     * The format of the html code must not be changed.
     * Any small change can affect the way the blocks are rendered and make them stop working.
     *
     * @param string $classname - A CSS classname.
     * @param string $role - A role for the div (optional).
     * @param int $items - The amount of content items (optional). Default is 2.
     *
     * @return array - The code for the block attributes.
     */
    public static function generate_html_content(string $classname, ?string $role = '', int $items = 2): array
    {
        $div = "<div class=\"$classname\">";
        if (!empty($role)) {
            $div = "<div role=\"$role\" class=\"$classname\">";
        }

        $html = '
  ' . $div . '

  </div>
  ';

        $content = [
            0 => '
' . $div . ''];

        for ($i = 1; $i <= $items; ++$i) {
            $item = count($content);
            $content[$item] = null;
            if ($i === $items) {
                $content[$item + 1] = '</div>
';
            } else {
                $content[$item + 1] = "
";
            }
        }

        return [
            'html' => $html,
            'content' => $content,
        ];
    }

    /**
     * Create a new block.
     *
     * @param string $name - The name of the block.
     * @param array $attrs - The attributes of the block (optional).
     * @param array $inner_blocks - The internal blocks (optional).
     * @param string $inner_html - The internal HTML (optional).
     * @param array $inner_content - The internal content (optional).
     * @return array - The new block.
     */
    public static function create_new_block(
        string $name,
        ?array $attrs = [],
        ?array $inner_blocks = [],
        ?string $inner_html = '',
        ?array $inner_content = []
    ): array {
        return [
            'blockName' => $name,
            'attrs' => $attrs,
            'innerBlocks' => $inner_blocks,
            'innerHTML' => $inner_html,
            'innerContent' => $inner_content,
        ];
    }

    /**
     * Create a new heading block.
     *
     * @param array $attrs - The attributes of the block.
     * @param string $text - The heading text.
     * @return array - The new heading block.
     */
    public static function create_block_heading(array $attrs, string $text): array
    {
        $level = isset($attrs['level']) ? strval($attrs['level']) : '2';
        $classname = $attrs['className'] ?? '';
        $html = '<h' . $level . ' class="wp-block-heading ' . $classname . '">';
        $html .= $text;
        $html .= '</h' . $level . '>';

        return self::create_new_block(
            Constants::BLOCK_HEADING,
            $attrs,
            [],
            $html,
            [$html]
        );
    }

    /**
     * Create a new paragraph block.
     *
     * @param array $attrs - The attributes of the block.
     * @param string $content - The paragraph text.
     * @return array - The new paragraph block.
     */
    public static function create_block_paragraph(array $attrs, string $content): array
    {
        if (isset($attrs['style']['spacing']['margin'])) {
            $margin = $attrs['style']['spacing']['margin'];
        }

        $styles =
            isset($margin) ?
            'style="margin-top: ' . $margin['top'] . '; margin-bottom: ' . $margin['bottom'] . ';"' :
            '';

        $classname = isset($attrs['className']) ?
            'class="' . $attrs['className'] . '"' : '';

        $html = '<p ' . $classname . $styles . '>' . $content . '</p>';

        return self::create_new_block(
            Constants::BLOCK_PARAGRAPH,
            $attrs,
            [],
            $html,
            [$html]
        );
    }

    /**
     * Create a new column block.
     *
     * @param array $attrs - The attributes of the block.
     * @param array $inner_blocks - The inner blocks.
     * @return array - The new column block.
     */
    public static function create_block_single_column(array $attrs, array $inner_blocks): array
    {
        $classname =
            isset($attrs['verticalAlignment']) ?
            'wp-block-column is-vertically-aligned-center' :
            'wp-block-column';

        $html_content = self::generate_html_content($classname);

        return self::create_new_block(
            Constants::BLOCK_SINGLE_COLUMN,
            $attrs,
            $inner_blocks,
            $html_content['html'],
            $html_content['content']
        );
    }

    /**
     * Create a new columns block.
     *
     * @param array $attrs - The attributes of the block.
     * @param array $inner_blocks - The inner blocks.
     * @return array - The new columns block.
     */
    public static function create_block_columns(array $attrs, array $inner_blocks): array
    {
        $html_content = self::generate_html_content("wp-block-columns");

        return self::create_new_block(
            Constants::BLOCK_CORE_COLUMNS,
            $attrs,
            $inner_blocks,
            $html_content['html'],
            $html_content['content']
        );
    }

    /**
     * Create a new columns block.
     *
     * @param array $attrs - The attributes of the block.
     * @return array - The new columns block.
     */
    public static function create_block_p4_columns(array $attrs): array
    {
        return self::create_new_block(
            Constants::BLOCK_P4_COLUMNS,
            $attrs,
            [],
            '',
            []
        );
    }

    /**
     * Create a new button block.
     *
     * @param array $attrs - The attributes of the block.
     * @param string $text - The button label.
     * @param string|null $link - The button link (optional).
     * @param bool $new_tab - If the button opens in a new tab (optional).
     *
     * @return array - The new button block.
     */
    public static function create_block_single_button(
        array $attrs,
        string $text,
        ?string $link = null,
        ?bool $new_tab = false,
    ): array {
        $classname = isset($attrs['className']) ? $attrs['className'] : '';
        $is_button = isset($attrs['tagName']) && $attrs['tagName'] === 'button';

        // phpcs:disable Generic.Files.LineLength.MaxExceeded
        if ($is_button) {
            $html = '
                <div class="wp-block-button ' . $classname . '"><button type="button" class="wp-block-button__link wp-element-button">' . $text . '</button></div>
            ';
        } elseif (!$link) {
            $html = '
            <div class="wp-block-button ' . $classname . '"><a class="wp-block-button__link wp-element-button">' . $text . '</a></div>
        ';
        } else {
            $target = $new_tab ? 'target="_blank" rel="noopener"' : 'target="_self"';
            $html = '
            <div class="wp-block-button ' . $classname . '"><a ' . $target . ' href="' . $link . '" class="wp-block-button__link wp-element-button">' . $text . '</a></div>
        ';
        }
        // phpcs:enable Generic.Files.LineLength.MaxExceeded

        return self::create_new_block(
            Constants::BLOCK_SINGLE_BUTTON,
            $attrs,
            [],
            $html,
            [$html]
        );
    }

    /**
     * Create a new buttons block.
     *
     * @param array $attrs - The attributes of the block.
     * @param array $inner_blocks - The inner blocks.
     * @return array - The new buttons block.
     */
    public static function create_block_buttons(array $attrs, array $inner_blocks): array
    {
        $classname =
            isset($attrs['className']) ?
            'wp-block-buttons ' . $attrs['className'] :
            'wp-block-buttons';

        $html_content = self::generate_html_content($classname);

        return self::create_new_block(
            Constants::BLOCK_BUTTONS,
            $attrs,
            $inner_blocks,
            $html_content['html'],
            $html_content['content']
        );
    }

    /**
     * Create a new media & text block.
     *
     * @param array $attrs - The attributes of the block.
     * @param array $inner_blocks - The inner blocks.
     * @param string $img_url - The image URL.
     * @param string $img_id - The image ID.
     * @return array - The new media & text block.
     */
    public static function create_media_text_block(
        array $attrs,
        array $inner_blocks,
        string $img_url,
        int $img_id
    ): array {
        // phpcs:disable Generic.Files.LineLength.MaxExceeded
        $html = array (
           0 => '
        <div class="wp-block-media-text is-stacked-on-mobile"><figure class="wp-block-media-text__media"><img src="' . $img_url . '" alt="" class="wp-image-' . $img_id . ' size-full"/></figure><div class="wp-block-media-text__content">',
           1 => null,
           2 => '

        ',
           3 => null,
           4 => '

        ',
           5 => null,
           6 => '</div></div>
        ',
        );
        // phpcs:enable Generic.Files.LineLength.MaxExceeded

        return self::create_new_block(
            Constants::BLOCK_MEDIA_TEXT,
            $attrs,
            $inner_blocks,
            $html[0] . $html[6],
            $html
        );
    }

    /**
     * Create a new Embed block.
     *
     * @param string $social_media_url - The Social Media URL.
     * @param string $type - The embed type.
     * @param $provider - The embed provider.
     *
     * @return array - The new Embed block.
     */
    public static function create_embed_block(
        string $social_media_url,
        string $type,
        string $provider,
    ): array {
        // phpcs:disable Generic.Files.LineLength.MaxExceeded
        $html_content = '<figure class="wp-block-embed is-type-' . $type . ' is-provider-' . $provider . ' wp-block-embed-' . $provider . '"><div class="wp-block-embed__wrapper">
        ' . $social_media_url . '
        </div></figure>';
        // phpcs:enable Generic.Files.LineLength.MaxExceeded

        $attrs = [];
        $attrs['type'] = $type;
        $attrs['providerNameSlug'] = $provider;
        $attrs['metadata']['name'] = $provider;
        $attrs['url'] = $social_media_url;
        $block['innerHTML'] = $html_content;
        $block['innerContent'][0] = $html_content;

        return self::create_new_block(
            Constants::BLOCK_EMBED,
            $attrs,
            [],
            $html_content,
            [$html_content],
        );
    }

    /**
     * Create a new Query Loop block.
     *
     * @param array $inner_blocks - The inner blocks.
     * @param array $attrs - The block attributes.
     * @param string $classname - The block CSS class name.
     * @param string $type - Whether the block is a Posts List or an Actions List.
     *
     * @return array - The new Post Query block.
     */
    public static function create_block_query(
        array $inner_blocks,
        array $attrs,
        string $classname,
        string $type = 'posts-list'
    ): array {
        $html = '
      <div class="wp-block-query ' . $type . ' p4-query-loop is-custom-layout-' . $classname . '">









      </div>
      ';

        $content = array (
        0 => '
    <div class="wp-block-query ' . $type . ' p4-query-loop is-custom-layout-' . $classname . '">',
        1 => null,
        2 => '

    ',
        3 => null,
        4 => '

    ',
        5 => null,
        6 => '

    ',
        7 => null,
        8 => '

    ',
        9 => null,
        10 => '

    ',
        11 => null,
        12 => '</div>
    ',
        );

        return self::create_new_block(
            Constants::BLOCK_QUERY,
            $attrs,
            $inner_blocks,
            $html,
            $content,
        );
    }

    /**
     * Create a new Query No Results block.
     *
     * @param array $inner_blocks - The inner blocks.
     * @param array $attrs - The block attributes.
     *
     * @return array - The new Query No Results block.
     */
    public static function create_block_query_no_results(array $inner_blocks, array $attrs): array
    {
        $html = '

        ';
        $content = array (
                0 => '
        ',
                1 => null,
                2 => '
        ',
        );

        return self::create_new_block(
            Constants::BLOCK_QUERY_NO_RESULTS,
            $attrs,
            $inner_blocks,
            $html,
            $content,
        );
    }

    /**
     * Create a new Group block.
     *
     * @param array $inner_blocks - The block's inner blocks.
     * @param array $attrs - The block's attributes.
     * @param string $aria_label - The block's ARIA label.
     *
     * @return array - The new Group block.
     */
    public static function create_group_block(array $inner_blocks, array $attrs, string $aria_label = ''): array
    {
        $classname =
            isset($attrs['className']) ?
            'wp-block-group ' . $attrs['className'] :
            'wp-block-group';

        $tagname = isset($attrs['tagName']) ? $attrs['tagName'] : 'div';

        $aria_label_attr = $aria_label !== '' ? ' aria-label="' . $aria_label . '"' : '';

        // IMPORTANT: DO NOT MODIFY THIS FORMAT!
        $inner_html =
        '<' . $tagname . ' class="' . $classname . '"' . $aria_label_attr . '>





        </' . $tagname . '>';

        // IMPORTANT: DO NOT MODIFY THIS FORMAT!
        $inner_content = array (
            0 => '
        <' . $tagname . ' class="' . $classname . '"' . $aria_label_attr . '>',
            1 => null,
            2 => '
        ',
            3 => null,
            4 => '
        ',
            5 => null,
            6 => '
        ',
            7 => null,
            8 => '</' . $tagname . '>
        ',
        );

        return self::create_new_block(
            Constants::BLOCK_GROUP,
            $attrs,
            $inner_blocks,
            $inner_html,
            $inner_content,
        );
    }

    /**
     * Create a new Post template.
     *
     * @param array $inner_blocks - The template inner blocks.
     * @param array $attrs - The template attributes.
     * @param string $type - The post template type ('posts-list' or 'actions-list').
     *
     * @return array - The new Post template.
     */
    public static function create_post_template(array $inner_blocks, array $attrs, string $type = ''): array
    {
        $html = '

      ';

        $content = array (
                    0 => '
            ',
                    1 => null,
                    2 => '
            ',
        );

        if ($type === 'actions-list') {
            $html = '





            ';

            $content = array (
                        0 => '
                ',
                        1 => null,
                        2 => '
                ',
                        3 => null,
                        4 => '
                ',
                        5 => null,
                        6 => '
                ',
            );
        }

        return self::create_new_block(
            Constants::BLOCK_POST_TEMPLATE,
            $attrs,
            $inner_blocks,
            $html,
            $content,
        );
    }

    /**
     * Create a new Accordion Heading block.
     *
     * @param string $text - The heading text.
     * @return array - The new Accordion Heading block.
     */
    public static function create_block_accordion_heading(string $text): array
    {
        $html = '<h3 class="wp-block-accordion-heading has-icon has-icon-right">
            <button type="button" class="wp-block-accordion-heading__toggle">
                <span class="wp-block-accordion-heading__toggle-title">' . $text . '</span>
                <span class="wp-block-accordion-heading__toggle-icon" aria-hidden="true">+</span>
            </button>
        </h3>';

        return self::create_new_block(
            Constants::BLOCK_ACCORDION_HEADING,
            [],
            [],
            $html,
            [$html]
        );
    }

    /**
     * Create a new Accordion Item block.
     *
     * @param array $inner_blocks - The inner blocks.
     *
     * @return array - The new Accordion Item block.
     */
    public static function create_block_accordion_item(array $inner_blocks): array
    {
        $html_content = self::generate_html_content("wp-block-accordion-item");

        return self::create_new_block(
            Constants::BLOCK_ACCORDION_ITEM,
            [],
            $inner_blocks,
            $html_content['html'],
            $html_content['content'],
        );
    }

    /**
     * Create a new Accordion Panel block.
     *
     * @param array $inner_blocks - The inner blocks.
     *
     * @return array - The new Accordion Panel block.
     */
    public static function create_block_accordion_panel(array $inner_blocks): array
    {
        $html_content = self::generate_html_content("wp-block-accordion-panel", "region");

        return self::create_new_block(
            Constants::BLOCK_ACCORDION_PANEL,
            [],
            $inner_blocks,
            $html_content['html'],
            $html_content['content'],
        );
    }

    /**
     * Create a new core Accordion block.
     *
     * @param array $classname - The classname, used for the style.
     * @param array $inner_blocks - The inner blocks.
     *
     * @return array - The new Accordion block.
     */
    public static function create_block_accordion(string $classname, array $inner_blocks): array
    {
        $html_content = self::generate_html_content(
            'wp-block-accordion ' . $classname . '',
            "group",
            count($inner_blocks)
        );

        return self::create_new_block(
            Constants::BLOCK_ACCORDION,
            ['className' => $classname],
            $inner_blocks,
            $html_content['html'],
            $html_content['content'],
        );
    }

    /**
     * Removes a class from a piece of html.
     *
     * @param string $html - The HTML.
     * @param string $classToRemove - The class to be removed.
     */
    public static function remove_class_from_html(string $html, string $classToRemove): string
    {
        return preg_replace_callback(
            '/class="([^"]*)"/',
            function ($matches) use ($classToRemove) {
                $classes = preg_split('/\s+/', trim($matches[1]));

                $classes = array_filter($classes, fn($c) => $c !== $classToRemove);

                if (empty($classes)) {
                    return '';
                }

                return 'class="' . implode(' ', $classes) . '"';
            },
            $html
        );
    }

    /**
     * Mark the lists of a pattern.
     *
     * @param array $blocks - A list of block data arrays.
     * @param callable $is_list - Callback to check if a block is the list of the pattern.
     * @return array - The transformed blocks.
     */
    public static function mark_pattern_lists(array $blocks, callable $is_list): array
    {
        foreach ($blocks as &$block) {
            if (!empty($block['blockName']) && $is_list($block)) {
                $block = self::mark_pattern_list($block);
                continue;
            }

            if (empty($block['innerBlocks']) || !is_array($block['innerBlocks'])) {
                continue;
            }

            $block['innerBlocks'] = self::mark_pattern_lists($block['innerBlocks'], $is_list);
        }

        unset($block);

        return $blocks;
    }

    /**
     * Mark a list block and its items inside.
     *
     * @param array $list - The list block data array.
     * @return array - The transformed block.
     */
    private static function mark_pattern_list(array $list): array
    {
        $list = self::add_class_to_block($list, PatternList::LIST_CLASS);

        foreach ($list['innerBlocks'] as &$item) {
            if (empty($item['blockName'])) {
                continue;
            }

            $item = self::add_class_to_block($item, PatternList::ITEM_CLASS);

            if ($item['blockName'] === Constants::BLOCK_GROUP) {
                $item = self::add_class_to_block($item, PatternList::LINK_CLASS);
                continue;
            }

            foreach ($item['innerBlocks'] as &$inner_block) {
                if (($inner_block['blockName'] ?? null) !== Constants::BLOCK_GROUP) {
                    continue;
                }

                $inner_block = self::add_class_to_block($inner_block, PatternList::LINK_CLASS);
                break;
            }
            unset($inner_block);
        }

        unset($item);

        return $list;
    }

    /**
     * Add a class to a block, in its attributes and in its saved HTML.
     *
     * @param array $block - A block data array.
     * @param string $classname - The class to add.
     * @return array - The transformed block.
     */
    public static function add_class_to_block(array $block, string $classname): array
    {
        $classes = preg_split('/\s+/', trim($block['attrs']['className'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);

        if (in_array($classname, $classes, true)) {
            return $block;
        }

        $classes[] = $classname;
        $block['attrs']['className'] = implode(' ', $classes);

        $block['innerHTML'] = self::add_class_to_first_tag($block['innerHTML'] ?? '', $classname);

        foreach ($block['innerContent'] ?? [] as $index => $content) {
            if (!is_string($content) || trim($content) === '') {
                continue;
            }

            $block['innerContent'][$index] = self::add_class_to_first_tag($content, $classname);
            break;
        }

        return $block;
    }

    /**
     * Add a class to the first tag of an HTML string.
     *
     * @param string $html - The HTML.
     * @param string $classname - The class to add.
     * @return string - The updated HTML.
     */
    private static function add_class_to_first_tag(string $html, string $classname): string
    {
        $processor = new WP_HTML_Tag_Processor($html);

        if (!$processor->next_tag()) {
            return $html;
        }

        $processor->add_class($classname);

        return $processor->get_updated_html();
    }

    /**
     * Check whenever is a heading block into a pattern.
     *
     * @param array $block - A block data array.
     * @param int|null $to_heading_level - The level to replace.
     * @param int|null $to_subheading_level - The level to replace.
     * @param string|null $subheading_placeholder - The placeholder that identifies the sub-heading.
     * @param string $heading_placeholder - The placeholder that identifies the heading.
     * @return array - The transformed block.
     */
    public static function transform_heading_levels(
        array $blocks,
        int|null $to_heading_level,
        int|null $to_subheading_level,
        string|null $subheading_placeholder,
        string $heading_placeholder = 'Enter title',
    ): array {
        foreach ($blocks as &$block) {
            // Process inner blocks first, so headings nested in containers are reached.
            if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
                $block['innerBlocks'] = self::transform_heading_levels(
                    $block['innerBlocks'],
                    $to_heading_level,
                    $to_subheading_level,
                    $subheading_placeholder,
                    $heading_placeholder
                );
            }

            $blockName = $block['blockName'] ?? null;
            $attrsPlaceholder = $block['attrs']['placeholder'] ?? null;

            if ($blockName !== 'core/heading' || !is_string($attrsPlaceholder)) {
                continue;
            }

            $attrsLevel = $block['attrs']['level'] ?? 2;
            $placeholder = strtolower($attrsPlaceholder);

            // Check for heading
            if (
                isset($to_heading_level) &&
                $placeholder === strtolower($heading_placeholder) &&
                $attrsLevel !== $to_heading_level
            ) {
                self::replace_heading_level($block, $attrsLevel, $to_heading_level);
                continue;
            }

            // Check for subheading
            if (
                !isset($to_subheading_level, $subheading_placeholder) ||
                $placeholder !== strtolower($subheading_placeholder) ||
                $attrsLevel === $to_subheading_level
            ) {
                continue;
            }

            self::replace_heading_level($block, $attrsLevel, $to_subheading_level);
        }

        unset($block);

        return $blocks;
    }

    /**
     * Replace the level of heading and update inner content and HTML
     * @param array $block - A block data array.
     * @param int $from_heading_level - The level to replace.
     * @param int $to_heading_level - The new level.
     * @return array - The transformed block.
     */
    public static function replace_heading_level(array &$block, int $from_heading_level, int $to_heading_level): array
    {
        $block['attrs']['level'] = $to_heading_level;

        // Replace both heading levels. The open and close tags.
        $patterns = [
            '/<h' . $from_heading_level . '\b/i',
            '/<\/h' . $from_heading_level . '>/i',
        ];
        $replacements = [
            '<h' . $to_heading_level,
            '</h' . $to_heading_level . '>',
        ];

        $block['innerHTML'] = preg_replace($patterns, $replacements, $block['innerHTML'] ?? '') ?? $block['innerHTML'];

        if (isset($block['innerContent'][0]) && is_string($block['innerContent'][0])) {
            $block['innerContent'][0] = preg_replace(
                $patterns,
                $replacements,
                $block['innerContent'][0]
            ) ?? $block['innerContent'][0];
        }

        return $block;
    }
}
