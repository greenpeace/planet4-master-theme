import {PluginPostStatusInfo} from '@wordpress/editor';
import {ToggleControl} from '@wordpress/components';
import {getSidebarFunctions} from './getSidebarFunctions';

const {__} = wp.i18n;

// The meta field
const INCLUDE_RELATED_POSTS = 'include_articles';

/**
 * Related Posts settings for the sidebar
 */
export const RelatedPostsSidebar = {
  getId: () => 'related-posts-toggle',
  render: () => {
    const {getParams} = getSidebarFunctions();
    const {value, setValue} = getParams(INCLUDE_RELATED_POSTS);

    return (
      <PluginPostStatusInfo>
        <ToggleControl
          __nextHasNoMarginBottom
          label={__('Include Related Posts', 'planet4-master-theme-backend')}
          value={value === 'yes'}
          checked={value === 'yes'}
          onChange={checked => setValue(checked ? 'yes' : '')}
        />
      </PluginPostStatusInfo>
    );
  },
};
