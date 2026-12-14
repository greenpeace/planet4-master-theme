import {registerActionsListBlock} from './blocks/ActionsList';
import {registerPostsListBlock} from './blocks/PostsList';
import {setupCustomSidebar} from './block-editor/setupCustomSidebar';
import {setupQueryLoopBlockExtension} from './block-editor/QueryLoopBlockExtension';
import {registerBlockTemplates} from './block-templates/register';
import {registerBlockStyles} from './block-styles';
import {registerBlockVariations} from './block-variations';
import {registerActionButtonTextBlock} from './blocks/ActionCustomButtonText';
import {setupBlockEditorValidations} from './block-editor/setupBlockEditorValidations';
import {addButtonLinkPasteWarning} from './block-editor/addButtonLinkPasteWarning';
import {addBlockFilters} from './block-editor/BlockFilters';
import {replaceTaxonomyTermSelectors} from './block-editor/replaceTaxonomyTermSelectors';
import {setupImageBlockExtension} from './block-editor/setupImageBlockExtension';
import {setupTaxonomyBreadcrumbBlock} from './block-editor/setupTaxonomyBreadcrumbBlock';
import {setupAuthorOverride} from './block-editor/setupAuthorOverride';

wp.domReady(() => {
  // Blocks
  registerPostsListBlock();
  registerActionButtonTextBlock();
  registerActionsListBlock();

  // Block Templates
  registerBlockTemplates();

  // Custom block styles
  registerBlockStyles();

  // Block variations
  registerBlockVariations();
});

// Editor behaviour(It should be executed after the DOM is ready).
setupQueryLoopBlockExtension();
setupCustomSidebar();
addButtonLinkPasteWarning();
addBlockFilters();
replaceTaxonomyTermSelectors();
setupImageBlockExtension();
setupBlockEditorValidations();
setupTaxonomyBreadcrumbBlock();
setupAuthorOverride();
