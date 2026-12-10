import {URLInput} from '../../block-editor/URLInput/URLInput';
import {TimelineFrontend} from './timeline';
import {URLDescriptionHelp} from './URLDescriptionHelp';
import {getUniqueId} from '../../functions/getUniqueId';
import {getAllBlocks} from '../../functions/getAllBlocks';

const {InspectorControls, RichText} = wp.blockEditor;
const {PanelBody, Tooltip, SelectControl} = wp.components;
import {select} from '@wordpress/data';
const {debounce} = wp.compose;
const {useState, useEffect, useMemo} = wp.element;
const {__} = wp.i18n;

/**
 * Check if the given timeline id already exists on this page.
 * This can happen if we duplicate a block for example.
 *
 * @param {string} timelineId - the Timeline block id.
 *
 * @return {boolean} Whether the timeline id is already given or not.
 */
const isTimelineIdReserved = timelineId => {
  const allBlocks = getAllBlocks(select('core/editor').getBlocks());
  return allBlocks.some(
    block => block.name === 'planet4-blocks/timeline' && block.attributes.timeline_id === timelineId
  );
};

const SORT_OPTIONS = [
  {label: __('Ascending', 'planet4-master-theme-backend'), value: 'asc'},
  {label: __('Descending', 'planet4-master-theme-backend'), value: 'desc'},
];

/**
 * Sidebar settings of the Timeline block. It is only mounted while the block is selected.
 *
 * @param {Object}   props               - The component props.
 * @param {Object}   props.attributes    - The block attributes.
 * @param {Function} props.setAttributes - Updates the block attributes.
 */
const TimelineSettings = ({attributes, setAttributes}) => {
  // Using a state to prevent the input losing the cursor position, a React issue reported multiple times
  const [sheetURL, setSheetURL] = useState(attributes.google_sheets_url);

  const debounceSheetURLUpdate = useMemo(
    () => debounce(value => setAttributes({google_sheets_url: value}), 300),
    [setAttributes]
  );

  return (
    <InspectorControls>
      <PanelBody title={__('Settings', 'planet4-master-theme-backend')}>
        <URLInput
          label={__('Google Sheets URL', 'planet4-master-theme-backend')}
          placeholder={__('Enter URL', 'planet4-master-theme-backend')}
          value={sheetURL}
          onChange={value => {
            setSheetURL(value);
            debounceSheetURLUpdate(value);
          }}
        />

        <URLDescriptionHelp />

        <SelectControl
          label={__('Sort order', 'planet4-master-theme-backend')}
          value={attributes.sort_order}
          options={SORT_OPTIONS}
          onChange={value => setAttributes({sort_order: value})}
        />
      </PanelBody>
      <PanelBody title={__('Learn more about this block', 'planet4-master-theme-backend')} initialOpen={false}>
        <p className="components-base-control__help">
          <a target="_blank" href="https://planet4.greenpeace.org/content/blocks/timeline/" rel="noreferrer">
            P4 Handbook Timeline
          </a>
          {' '} &#8987;
        </p>
      </PanelBody>
    </InspectorControls>
  );
};

const renderView = (attributes, toAttribute) => (
  <section className={`block timeline-block ${attributes.className ?? ''}`}>
    <Tooltip text={__('Edit text', 'planet4-master-theme-backend')}>
      <header>
        <RichText
          tagName="h2"
          className="page-section-header"
          placeholder={__('Enter title', 'planet4-master-theme-backend')}
          value={attributes.timeline_title}
          onChange={toAttribute('timeline_title')}
          withoutInteractiveFormatting
          maxLength={40}
          allowedFormats={[]}
        />
      </header>
    </Tooltip>
    <RichText
      tagName="p"
      className="page-section-description"
      placeholder={__('Enter description', 'planet4-master-theme-backend')}
      value={attributes.description}
      onChange={toAttribute('description')}
      withoutInteractiveFormatting
      maxLength={200}
      allowedFormats={['core/bold', 'core/italic']}
    />
    {!attributes.google_sheets_url ?
      <div className="block-edit-mode-warning components-notice is-warning">
        { __('Please include a Sheet URL.', 'planet4-master-theme-backend') }
      </div> :
      <TimelineFrontend attributes={{isEditing: true, ...attributes}} />
    }
  </section>
);

export const TimelineEditor = ({isSelected, attributes, setAttributes}) => {
  const toAttribute = attributeName => value => setAttributes({[attributeName]: value});

  // Set a timeline id in the attributes, if it doesn't exist yet.
  useEffect(() => {
    if (!attributes.timeline_id || isTimelineIdReserved(attributes.timeline_id)) {
      setAttributes({timeline_id: getUniqueId('tl')});
    }
  }, []);

  return (
    <>
      {renderView(attributes, toAttribute)}
      {isSelected &&
        <TimelineSettings attributes={attributes} setAttributes={setAttributes} />
      }
    </>
  );
};
