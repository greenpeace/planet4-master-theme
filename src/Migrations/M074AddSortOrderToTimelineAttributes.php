<?php

namespace P4\MasterTheme\Migrations;

use P4\MasterTheme\MigrationRecord;
use P4\MasterTheme\MigrationScript;

/**
 * Migrate our custom Timeline block to include sort order attribute.
 */
class M074AddSortOrderToTimelineAttributes extends MigrationScript
{
    private const HYDRATE_MARKER = 'data-hydrate="planet4-blocks/timeline"';
    private const SORT_ORDER_KEY = '&quot;sort_order&quot;';
    private const SORT_ORDER_DEFAULT = '&quot;sort_order&quot;:&quot;asc&quot;';

    /**
     * Perform the actual migration.
     *
     * @param MigrationRecord $record Information on the execution, can be used to add logs.
     * phpcs:disable SlevomatCodingStandard.Functions.UnusedParameter -- interface implementation
     */
    public static function execute(MigrationRecord $record): void
    {
        $check_is_valid_block = function ($block) {
            return self::check_is_valid_block($block);
        };

        $transform_block = function ($block) {
            return self::transform_block($block);
        };

        Utils\Functions::execute_block_migration(
            Utils\Constants::P4_TIMELINE_BLOCK,
            $check_is_valid_block,
            $transform_block,
        );
    }
    // phpcs:enable SlevomatCodingStandard.Functions.UnusedParameter

    /**
     * Check whether the block is a P4 Timeline block
     *
     * @param array $block - A block data array.
     */
    private static function check_is_valid_block(array $block): bool
    {
        if (($block['blockName'] ?? null) !== Utils\Constants::P4_TIMELINE_BLOCK) {
            return false;
        }

        // Skip blocks that are already migrated
        return is_string($block['innerHTML'] ?? null) && self::needs_sort_order($block['innerHTML']);
    }

    /**
     * Add the sort_order to the block's saved markup
     *
     * @param array $block - A block data array.
     * @return array - The transformed blocks (title, description, accordion) in a Group.
     */
    private static function transform_block(array $block): array // Using the parameter as a reference to update it
    {
        $block['innerHTML'] = self::add_sort_order($block['innerHTML']);

        foreach ($block['innerContent'] ?? [] as $index => $inner_content) {
            if (!is_string($inner_content)) {
                continue;
            }

            $block['innerContent'][$index] = self::add_sort_order($inner_content);
        }

        return $block;
    }

    /**
     * Whether the markup is a Timeline block wrapper without a sort order.
     *
     * @param string $html - The block markup.
     */
    private static function needs_sort_order(string $html): bool
    {
        return str_contains($html, self::HYDRATE_MARKER) && !str_contains($html, self::SORT_ORDER_KEY);
    }

    /**
     * Append "sort_order" at the end of the data-attributes JSON
     *
     * @param string $html - The block markup.
     * @return string - The updated markup.
     */
    private static function add_sort_order(string $html): string
    {
        if (!self::needs_sort_order($html)) {
            return $html;
        }

        return preg_replace_callback(
            '/(data-attributes="\{)([^"]*)\}"/',
            function (array $matches): string {
                $separator = $matches[2] === '' ? '' : ',';
                return $matches[1] . $matches[2] . $separator . self::SORT_ORDER_DEFAULT . '}"';
            },
            $html,
            1
        ) ?? $html;
    }
}
