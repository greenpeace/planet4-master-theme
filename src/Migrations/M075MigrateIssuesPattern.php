<?php

namespace P4\MasterTheme\Migrations;

use P4\MasterTheme\MigrationRecord;
use P4\MasterTheme\MigrationScript;
use P4\MasterTheme\Blocks\PatternList;

/**
 * Migrate Patterns.
 */
class M075MigrateIssuesPattern extends MigrationScript
{
    /**
     * Perform the actual migration.
     *
     * @param MigrationRecord $record Information on the execution, can be used to add logs.
     * phpcs:disable SlevomatCodingStandard.Functions.UnusedParameter -- interface implementation
     */
    protected static function execute(MigrationRecord $record): void
    {
        $check_is_valid_block = function ($block) {
            return self::check_is_valid_block($block);
        };

        $transform_block = function ($block) {
            return self::transform_block($block);
        };

        Utils\Functions::execute_pattern_migration(
            Utils\Constants::BLOCK_PATTERN_ISSUES,
            $check_is_valid_block,
            $transform_block,
        );
    }

    /**
     * Check whether a pattern is an Issues block pattern.
     *
     * @param array $block - A block data array.
     */
    private static function check_is_valid_block(array $block): bool
    {
        if (!is_array($block) || !isset($block['blockName'])) {
            return false;
        }

        return $block['blockName'] === Utils\Constants::BLOCK_TEMPLATE_ISSUES;
    }

    /**
     * Transform the blocks.
     *
     * @param array $block - A block data array.
     * @return array - The transformed block.
     */
    private static function transform_block(array $block): array
    {
        unset($block['attrs']['current_post_id']);

        if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
            $block['innerBlocks'] = self::transform_list($block['innerBlocks']);
        }

        return $block;
    }

    /**
     * Render the items container as <ul> and each item as <li>.
     *
     * Each item is also marked, so its content is wrapped in its title link (see Blocks\PatternList).
     *
     * @param array $blocks - A list of block data arrays.
     * @return array - The transformed blocks.
     */
    private static function transform_list(array $blocks): array
    {
        foreach ($blocks as &$block) {
            if (!self::is_items_container($block)) {
                if (!empty($block['innerBlocks'])) {
                    $block['innerBlocks'] = self::transform_list($block['innerBlocks']);
                }
                continue;
            }

            $block = Utils\Functions::change_block_tag_name($block, 'ul');

            foreach ($block['innerBlocks'] as &$item) {
                if (($item['blockName'] ?? null) !== Utils\Constants::BLOCK_GROUP) {
                    continue;
                }

                $item = Utils\Functions::change_block_tag_name($item, 'li');
                $item = Utils\Functions::add_class_to_block($item, PatternList::LINK_CLASS);

                // Item titles from level 5 to 3, it is the same as the current pattern template.
                foreach ($item['innerBlocks'] as &$inner_block) {
                    if (($inner_block['blockName'] ?? null) !== Utils\Constants::BLOCK_HEADING) {
                        continue;
                    }

                    if (!((int) ($inner_block['attrs']['level'] ?? 2) === 5)) {
                        continue;
                    }

                    Utils\Functions::replace_heading_level($inner_block, 5, 3);
                }
                unset($inner_block);
            }
            unset($item);
        }
        unset($block);

        return $blocks;
    }

    /**
     * Check whether a block is the group containing the items.
     *
     * @param array $block - A block data array.
     */
    private static function is_items_container(array $block): bool
    {
        return ($block['blockName'] ?? null) === Utils\Constants::BLOCK_GROUP &&
            str_contains($block['attrs']['className'] ?? '', 'is-style-space-evenly');
    }
}
