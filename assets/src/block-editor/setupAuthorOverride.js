const {__, sprintf} = wp.i18n;
const {registerPlugin} = wp.plugins;
const {PluginPostStatusInfo} = wp.editor;
const {useSelect, useDispatch} = wp.data;
const {useEffect, useMemo, useState} = wp.element;
const {Button, Dropdown, TextControl, __experimentalHStack: HStack} = wp.components;
const {__experimentalInspectorPopoverHeader: InspectorPopoverHeader} = wp.blockEditor;

const META_KEY = 'p4_author_override';
const POST_TYPE = 'post';

const useBelowAuthorRow = element => {
  useEffect(() => {
    const fill = element?.closest('.p4-author-override');
    const rows = fill?.parentElement;
    if (!rows) {
      return;
    }

    // eslint-disable-next-line @wordpress/i18n-text-domain -- Same string as the core Author row label.
    const authorLabel = __('Author');
    const isAuthorRow = row => row !== fill &&
      row.querySelector(':scope > .editor-post-panel__row-label')?.textContent === authorLabel;

    const reorder = () => {
      const children = [...rows.children];
      const authorIndex = children.findIndex(isAuthorRow);
      children.forEach((row, index) => {
        if (row === fill) {
          return;
        }
        const order = authorIndex >= 0 && index > authorIndex ? '1' : '';
        if (row.style.order !== order) {
          row.style.order = order;
        }
      });
    };

    reorder();
    // Rows are added and removed, e.g. the Template row once templates are loaded.
    const observer = new MutationObserver(reorder);
    observer.observe(rows, {childList: true});

    return () => {
      observer.disconnect();
      [...rows.children].forEach(row => {
        row.style.order = '';
      });
    };
  }, [element]);
};

/**
 * "Author override" row of the post summary in the editor sidebar, just below the core Author row.
 * Like the core Author row, clicking its value opens a popover to edit it.
 * The `p4_author_override` meta replaces the author name shown on the post.
 */
const AuthorOverride = () => {
  const {postType, authorOverride} = useSelect(select => {
    const {getCurrentPostType, getEditedPostAttribute} = select('core/editor');
    return {
      postType: getCurrentPostType(),
      authorOverride: getEditedPostAttribute('meta')?.[META_KEY] || '',
    };
  }, []);
  const {editPost} = useDispatch('core/editor');

  // Same popover position as the core Author row.
  const [popoverAnchor, setPopoverAnchor] = useState(null);
  const popoverProps = useMemo(() => ({
    anchor: popoverAnchor,
    placement: 'left-start',
    offset: 36,
    shift: true,
  }), [popoverAnchor]);

  useBelowAuthorRow(popoverAnchor);

  if (POST_TYPE !== postType) {
    return null;
  }

  const label = __('Author override', 'planet4-master-theme-backend');
  const toggleLabel = authorOverride ?
    // translators: %s: Author override name.
    sprintf(__('Change author override: %s', 'planet4-master-theme-backend'), authorOverride) :
    __('Set author override', 'planet4-master-theme-backend');

  return (
    <PluginPostStatusInfo className="p4-author-override">
      <HStack className="editor-post-panel__row" ref={setPopoverAnchor}>
        <div className="editor-post-panel__row-label">{label}</div>
        <div className="editor-post-panel__row-control">
          <Dropdown
            popoverProps={popoverProps}
            contentClassName="editor-post-author__panel-dialog p4-author-override__panel-dialog"
            focusOnMount
            renderToggle={({isOpen, onToggle}) => (
              <Button
                size="compact"
                variant="tertiary"
                aria-expanded={isOpen}
                aria-label={toggleLabel}
                onClick={onToggle}
              >
                {authorOverride || __('None', 'planet4-master-theme-backend')}
              </Button>
            )}
            renderContent={({onClose}) => (
              <div className="editor-post-author p4-author-override__panel">
                <InspectorPopoverHeader title={label} onClose={onClose} />
                <TextControl
                  __next40pxDefaultSize
                  __nextHasNoMarginBottom
                  label={__('Author name', 'planet4-master-theme-backend')}
                  help={__('Enter author name if you want to override the author', 'planet4-master-theme-backend')}
                  value={authorOverride}
                  onChange={value => editPost({meta: {[META_KEY]: value}})}
                />
              </div>
            )}
          />
        </div>
      </HStack>
    </PluginPostStatusInfo>
  );
};

export const setupAuthorOverride = () => {
  registerPlugin('p4-author-override', {
    render: AuthorOverride,
  });
};
