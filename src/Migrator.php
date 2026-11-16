<?php

namespace P4\MasterTheme;

use P4\MasterTheme\Migrations\M001EnableEnFormFeature;
use P4\MasterTheme\Migrations\M002EnableLazyYoutube;
use P4\MasterTheme\Migrations\M004UpdateMissingMediaPath;
use P4\MasterTheme\Migrations\M003UpdateArticlesBlockAttribute;
use P4\MasterTheme\Migrations\M005TurnBoxoutSettingIntoBlock;
use P4\MasterTheme\Migrations\M006MoveFeaturesToSeparateOption;
use P4\MasterTheme\Migrations\M007RemoveEnhancedDonateButtonOption;
use P4\MasterTheme\Migrations\M008RemoveArticlesDefaultOptions;
use P4\MasterTheme\Migrations\M009PopulateCookiesFields;
use P4\MasterTheme\Migrations\M010RemoveGdprPluginOptions;
use P4\MasterTheme\Migrations\M011RemoveSmartsheetOption;
use P4\MasterTheme\Migrations\M012RemoveThemeEditorOption;
use P4\MasterTheme\Migrations\M013RemoveDuplicatedOptions;
use P4\MasterTheme\Migrations\M014RemoveDropdownNavigationMenusOption;
use P4\MasterTheme\Migrations\M015RemoveListingPagesBackgroundImage;
use P4\MasterTheme\Migrations\M016CreateDefaultActionType;
use P4\MasterTheme\Migrations\M017NewIAToggle;
use P4\MasterTheme\Migrations\M018MigrateDonateButtonSetting;
use P4\MasterTheme\Migrations\M019MigrateReadingTime;
use P4\MasterTheme\Migrations\M020MigrateCommentsSettings;
use P4\MasterTheme\Migrations\M021MigrateDefaultPostType;
use P4\MasterTheme\Migrations\M022UpdatePostRevisions;
use P4\MasterTheme\Migrations\M023EnablePlanet4Blocks;
use P4\MasterTheme\Migrations\M024RemoveNewIdentitySylesOption;
use P4\MasterTheme\Migrations\M025CreateDefaultPostsPage;
use P4\MasterTheme\Migrations\M026ReplaceDeprecatedColorsFromContent;
use P4\MasterTheme\Migrations\M027RemoveListingPageGridViewOption;
use P4\MasterTheme\Migrations\M028MovePageHeaderSideBarOptions;
use P4\MasterTheme\Migrations\M029RemoveTemplateEditorOption;
use P4\MasterTheme\Migrations\M030RemovePurgeOnFeatureChangeOption;
use P4\MasterTheme\Migrations\M031MigrateMediaBlockToAudioVideoBlock;
use P4\MasterTheme\Migrations\M032MigrateSplit2ColumnBlock;
use P4\MasterTheme\Migrations\M033MigrateSocialMediaTwitterBlockToEmbedBlock;
use P4\MasterTheme\Migrations\M034PrePopulateOldPostsArchiveNotice;
use P4\MasterTheme\Migrations\M035MigrateCampaignCoversToP4ColumnsBlock;
use P4\MasterTheme\Migrations\M036RemoveEnFormOptions;
use P4\MasterTheme\Migrations\M037MigrateCoversContentBlockToPostsListBlock;
use P4\MasterTheme\Migrations\M038RemoveCustomSiteIcon;
use P4\MasterTheme\Migrations\M039EnableNewSocialSharePlatforms;
use P4\MasterTheme\Migrations\M040ReplaceSpecialCharactersInPostsContent;
use P4\MasterTheme\Migrations\M041SetDefaultSocialSharingOption;
use P4\MasterTheme\Migrations\M042FixPostsListMigration;
use P4\MasterTheme\Migrations\M043SwitchClassesInImageBlock;
use P4\MasterTheme\Migrations\M044SetDefaultUrlPassthroughOption;
use P4\MasterTheme\Migrations\M045ReplaceTaxonomyInQueryBlock;
use P4\MasterTheme\Migrations\M046MigrateArticlesBlockToPostsListBlock;
use P4\MasterTheme\Migrations\M047EnableTransparentNavigation;
use P4\MasterTheme\Migrations\M048SetDefaultTaxonomyBreadcrumb;
use P4\MasterTheme\Migrations\M049MigrateCoversBlockToActionsListBlock;
use P4\MasterTheme\Migrations\M050AddTagsBackInPostsListBlock;
use P4\MasterTheme\Migrations\M052RollbackToPreviousRevision;
use P4\MasterTheme\Migrations\M053CustomisePostsListSeeAllLink;
use P4\MasterTheme\Migrations\M054PostsActionsListHeaderButtonUpdate;
use P4\MasterTheme\Migrations\M055AddDefaultSiteIcon;
use P4\MasterTheme\Migrations\M056UpdateQuickLinksClassName;
use P4\MasterTheme\Migrations\M057ActionsListBlockLoadMore;
use P4\MasterTheme\Migrations\M058ReplaceTagsRedirections;
use P4\MasterTheme\Migrations\M059AddMissingTypeToButtons;
use P4\MasterTheme\Migrations\M060RemoveCountrySelectorText;
use P4\MasterTheme\Migrations\M061RemovePlanet4BlocksFeature;
use P4\MasterTheme\Migrations\M062ActionsListStretchedLinkRefactor;
use P4\MasterTheme\Migrations\M063ActionsListCarouselAccessibility;
use P4\MasterTheme\Migrations\M064RemoveStaleDatetimeFromPostsListBlock;
use P4\MasterTheme\Migrations\M065ReplaceMetaBlock;
use P4\MasterTheme\Migrations\M066RemoveNewTimelineBlockOption;
use P4\MasterTheme\Migrations\M067EnableGooglePreferredSourceButton;
use P4\MasterTheme\Migrations\M068EmptyGalleryBlockStaticContent;
use P4\MasterTheme\Migrations\M069RemoveMandatoryImageAltTextFeature;
use P4\MasterTheme\Migrations\M070UpdateCarouselHeaderFirstImage;
use P4\MasterTheme\Migrations\M071MigrateAccordionBlock;
use P4\MasterTheme\Migrations\M072RemoveUnusedMetaFields;
use P4\MasterTheme\Migrations\M069MigrateHeadingOfPatterns;
use P4\MasterTheme\Migrations\M070MigrateIssuesPattern;
use P4\MasterTheme\Migrations\M071MigrateDeepDivePattern;
use P4\MasterTheme\Migrations\M072MigrateHighlightedCtaPattern;
use P4\MasterTheme\Migrations\M073MigrateRealityCheckPattern;
use P4\MasterTheme\Migrations\M074MigrateQuickLinksPattern;
use P4\MasterTheme\Migrations\M075MigrateIssuesPattern;

/**
 * Run any new migration scripts and record results in the log.
 */
class Migrator
{
    /**
     * Run any new migration scripts and record results in the log.
     */
    public static function migrate(): void
    {

        // Fetch migration script ids that have run from WP option.
        $log = MigrationLog::from_wp_options();

        /**
         * @var MigrationScript[] $scripts
         */
        $scripts = [
            M001EnableEnFormFeature::class,
            M002EnableLazyYoutube::class,
            M004UpdateMissingMediaPath::class,
            M003UpdateArticlesBlockAttribute::class,
            M005TurnBoxoutSettingIntoBlock::class,
            M006MoveFeaturesToSeparateOption::class,
            M007RemoveEnhancedDonateButtonOption::class,
            M008RemoveArticlesDefaultOptions::class,
            M009PopulateCookiesFields::class,
            M010RemoveGdprPluginOptions::class,
            M011RemoveSmartsheetOption::class,
            M012RemoveThemeEditorOption::class,
            M013RemoveDuplicatedOptions::class,
            M014RemoveDropdownNavigationMenusOption::class,
            M015RemoveListingPagesBackgroundImage::class,
            M016CreateDefaultActionType::class,
            M017NewIAToggle::class,
            M018MigrateDonateButtonSetting::class,
            M019MigrateReadingTime::class,
            M020MigrateCommentsSettings::class,
            M021MigrateDefaultPostType::class,
            M022UpdatePostRevisions::class,
            M023EnablePlanet4Blocks::class,
            M024RemoveNewIdentitySylesOption::class,
            M025CreateDefaultPostsPage::class,
            M026ReplaceDeprecatedColorsFromContent::class,
            M027RemoveListingPageGridViewOption::class,
            M028MovePageHeaderSideBarOptions::class,
            M029RemoveTemplateEditorOption::class,
            M030RemovePurgeOnFeatureChangeOption::class,
            M031MigrateMediaBlockToAudioVideoBlock::class,
            M032MigrateSplit2ColumnBlock::class,
            M033MigrateSocialMediaTwitterBlockToEmbedBlock::class,
            M034PrePopulateOldPostsArchiveNotice::class,
            M035MigrateCampaignCoversToP4ColumnsBlock::class,
            M036RemoveEnFormOptions::class,
            M037MigrateCoversContentBlockToPostsListBlock::class,
            M038RemoveCustomSiteIcon::class,
            M039EnableNewSocialSharePlatforms::class,
            M040ReplaceSpecialCharactersInPostsContent::class,
            M041SetDefaultSocialSharingOption::class,
            M042FixPostsListMigration::class,
            M043SwitchClassesInImageBlock::class,
            M044SetDefaultUrlPassthroughOption::class,
            M045ReplaceTaxonomyInQueryBlock::class,
            M046MigrateArticlesBlockToPostsListBlock::class,
            M047EnableTransparentNavigation::class,
            M048SetDefaultTaxonomyBreadcrumb::class,
            M049MigrateCoversBlockToActionsListBlock::class,
            M050AddTagsBackInPostsListBlock::class,
            M052RollbackToPreviousRevision::class,
            M053CustomisePostsListSeeAllLink::class,
            M054PostsActionsListHeaderButtonUpdate::class,
            M055AddDefaultSiteIcon::class,
            M056UpdateQuickLinksClassName::class,
            M057ActionsListBlockLoadMore::class,
            M058ReplaceTagsRedirections::class,
            M059AddMissingTypeToButtons::class,
            M060RemoveCountrySelectorText::class,
            M061RemovePlanet4BlocksFeature::class,
            M062ActionsListStretchedLinkRefactor::class,
            M063ActionsListCarouselAccessibility::class,
            M064RemoveStaleDatetimeFromPostsListBlock::class,
            M065ReplaceMetaBlock::class,
            M066RemoveNewTimelineBlockOption::class,
            M067EnableGooglePreferredSourceButton::class,
            M068EmptyGalleryBlockStaticContent::class,
            M069RemoveMandatoryImageAltTextFeature::class,
            M070UpdateCarouselHeaderFirstImage::class,
            M071MigrateAccordionBlock::class,
            M072RemoveUnusedMetaFields::class,
            M069MigrateHeadingOfPatterns::class,
            M070MigrateIssuesPattern::class,
            M071MigrateDeepDivePattern::class,
            M072MigrateHighlightedCtaPattern::class,
            M073MigrateRealityCheckPattern::class,
            M074MigrateQuickLinksPattern::class,
            M075MigrateIssuesPattern::class,
        ];

        // Loop migrations and run those that haven't run yet.
        foreach ($scripts as $script) {
            if ($log->already_ran($script::get_id())) {
                continue;
            }

            $record = $script::run();
            $log->add($record);
        }

        $log->persist();
    }
}
